<?php

declare(strict_types=1);

namespace App\Domain\Imports;

use App\Domain\Ledger\Money;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Stage
{
    /** @param array<string,mixed> $d */
    public function parse(string $ws, string $key, UploadedFile $file, array $d): void
    {
        $account = DB::table('accounts')->where(['workspace_id' => $ws, 'id' => $d['account_id']])->whereNull('archived_at')->firstOrFail();
        DB::table('categories')->where(['workspace_id' => $ws, 'id' => $d['category_id']])->whereNull('archived_at')->firstOrFail();
        $digits = DB::table('currencies')->where('code', $account->currency)->value('exponent');
        $mapping = array_intersect_key($d, array_flip(['date', 'amount', 'currency', 'note', 'source', 'format']));
        $json = json_encode($mapping, JSON_THROW_ON_ERROR);
        if (! empty($d['template'])) {
            DB::table('import_templates')->updateOrInsert(['workspace_id' => $ws, 'name' => $d['template']], ['mapping' => $json]);
        }
        abort_if(DB::table('import_batches')->where('id', $key)->exists(), 409);
        DB::table('import_batches')->insert(['workspace_id' => $ws, 'id' => $key, 'currency' => $account->currency, 'account_id' => $account->id, 'category_id' => $d['category_id'], 'mapping' => $json]);
        $stream = fopen($file->getPathname(), 'rb');
        if (! $stream) {
            abort(422);
        }
        try {
            $bom = (string) fread($stream, 3);
            rewind($stream);
            if ($bom === "\xef\xbb\xbf") {
                fseek($stream, 3);
            } elseif (in_array(substr($bom, 0, 2), ["\xff\xfe", "\xfe\xff"], true)) {
                fseek($stream, 2);
                $encoding = $bom[0] === "\xff" ? 'UTF-16LE' : 'UTF-16BE';
                abort_unless(stream_filter_append($stream, "convert.iconv.$encoding.UTF-8", STREAM_FILTER_READ) !== false, 422);
            }
            $first = fgets($stream, 4097);
            if (! $first || ! mb_check_encoding($first, 'UTF-8')) {
                abort(422);
            }
            $separator = ',';
            $columns = [];
            foreach ([',', ';', "\t"] as $sep) {
                $header = array_map(fn ($x) => trim((string) $x), str_getcsv($first, $sep, '"', ''));
                if (count($header) > count($columns)) {
                    $columns = $header;
                    $separator = $sep;
                }
            }
            if (count($columns) !== count(array_unique($columns)) || count($columns) > 100) {
                abort(422);
            }
            $indexes = [];
            foreach (['date', 'amount', 'currency', 'note', 'source'] as $field) {
                if (empty($d[$field])) {
                    continue;
                }
                $pos = array_search($d[$field], $columns, true);
                if ($pos === false || in_array($pos, $indexes, true)) {
                    throw ValidationException::withMessages(['mapping' => 'invalid']);
                }
                $indexes[$field] = $pos;
            }
            $line = 0;
            $chunk = [];
            while (($fields = fgetcsv($stream, null, $separator, '"', '')) !== false) {
                if (++$line > 10000) {
                    abort(422);
                }
                $base = ['workspace_id' => $ws, 'id' => (string) Str::uuid(), 'batch_id' => $key, 'line' => $line];
                $values = ['amount_minor' => null, 'effective_date' => null, 'note' => null, 'fingerprint' => null, 'source' => null, 'status' => 'invalid', 'issue' => 'columns'];
                if (count($fields) === count($columns) && mb_check_encoding($fields, 'UTF-8') && ! str_contains(implode('', $fields), "\0")) {
                    $raw = [];
                    foreach ($indexes as $field => $pos) {
                        $raw[$field] = trim((string) $fields[$pos]);
                    }
                    $values = $this->normalize($raw, $d['format'], $account->id, $account->currency, $digits) + $values;
                }
                $chunk[] = $base + $values;
                if (count($chunk) === 250) {
                    DB::table('import_rows')->insert($chunk);
                    $chunk = [];
                }
            }
            if (! $line) {
                abort(422);
            }
            if ($chunk) {
                DB::table('import_rows')->insert($chunk);
            }
        } finally {
            fclose($stream);
        }
        // Flag every matching row, including both copies within the same preview.
        DB::update(<<<'SQL'
UPDATE import_rows r SET status='review',issue=CASE WHEN r.issue='dateReview' THEN 'both' ELSE 'duplicate' END
WHERE r.workspace_id=? AND r.batch_id=? AND r.status<>'invalid' AND (
 EXISTS(SELECT 1 FROM import_rows x WHERE x.workspace_id=r.workspace_id AND x.id<>r.id AND x.fingerprint=r.fingerprint)
 OR (r.source IS NOT NULL AND EXISTS(SELECT 1 FROM import_rows x WHERE x.workspace_id=r.workspace_id AND x.id<>r.id AND x.source=r.source)))
SQL, [$ws, $key]);
    }

    /** @param array<string,string> $raw
     * @return array<string,mixed>
     */
    private function normalize(array $raw, string $format, string $account, string $currency, int $digits): array
    {
        $date = DateTimeImmutable::createFromFormat('!'.$format, $raw['date']);
        if (! $date || $date->format($format) !== $raw['date'] || $date->format('Y') < '1000') {
            return ['issue' => 'date'];
        }
        if ($raw['currency'] !== $currency) {
            return ['issue' => 'currency'];
        }
        $value = $raw['amount'];
        if (strlen($value) > 24) {
            return ['issue' => 'amount'];
        }
        try {
            $amount = Money::minor(preg_replace('/^[+-]/', '', $value) ?? '', $digits);
        } catch (ValidationException) {
            return ['issue' => 'amount'];
        }
        if (str_starts_with($value, '-')) {
            $amount = -$amount;
        }
        $note = $raw['note'] ?? '';
        if (mb_strlen($note) > 180) {
            return ['issue' => 'note'];
        }
        $local = $date->format('Y-m-d');
        $review = $format !== 'Y-m-d' && $date->format('d') <= '12' && $date->format('d') !== $date->format('m');

        return ['effective_date' => $local, 'amount_minor' => $amount, 'note' => $note,
            'fingerprint' => hash('sha256', implode('|', [$account, $currency, $local, $amount, mb_strtolower(preg_replace('/\s+/u', ' ', $note) ?? '')])),
            'source' => ($raw['source'] ?? '') !== '' ? hash('sha256', $account.'|'.$raw['source']) : null, 'status' => $review ? 'review' : 'ready', 'issue' => $review ? 'dateReview' : null];
    }
}
