<?php

declare(strict_types=1);

namespace App\Domain\Ledger;

use App\Domain\Identity\Audit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Post
{
    /** @param array<string,mixed> $data */
    public function execute(User $actor, array $data): string
    {
        $workspace = $actor->personalWorkspace()->id;
        $key = $data['key'];
        $file = $data['file'] ?? null;
        unset($data['key'],$data['file']);
        if ($file) {
            $data['file_hash'] = hash('sha256', $file->get());
        }
        if (isset($data['tags'])) {
            sort($data['tags']);
        }
        if (isset($data['splits'])) {
            foreach ($data['splits'] as $i => $split) {
                ksort($split);
                $data['splits'][$i] = $split;
            }
        }
        ksort($data);
        $hash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($actor, $workspace, $key, $file, $data, $hash) {
            // Serialize retries and catalog edits for a personal workspace.
            DB::table('workspaces')->where('id', $workspace)->lockForUpdate()->firstOrFail();
            $entries = DB::table('journal_entries')->where('workspace_id', $workspace);
            $prior = (clone $entries)->where('idempotency_key', $key)->first();
            if ($prior) {
                abort_if($prior->payload_hash !== $hash, 409);

                return $prior->id;
            }
            $kind = Kind::from($data['kind']);
            $reversal = $data['reversal_of'] ?? null;
            $replacement = $data['replacement_of'] ?? null;
            if ($replacement) {
                abort_unless((clone $entries)->where('reversal_of', $replacement)->exists() && ! (clone $entries)->where('replacement_of', $replacement)->exists(), 409);
            }
            if ($kind === Kind::Reversal) {
                $original = (clone $entries)->where('status', 'posted')->where('id', $reversal)->firstOrFail();
                abort_if($original->reversal_of || (clone $entries)->where('reversal_of', $reversal)->exists(), 409);
                $date = $original->effective_date;
                $currency = $original->currency;
                $lines = [];
                foreach (DB::table('journal_lines')->where(['workspace_id' => $workspace, 'entry_id' => $reversal])->get() as $line) {
                    $lines[] = [$line->ledger_id, -$line->signed_minor];
                }
                $ids = DB::table('postings')->where(['workspace_id' => $workspace, 'entry_id' => $reversal])->whereNotNull('account_id')->pluck('account_id');
                DB::table('accounts')->where('workspace_id', $workspace)->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            } else {
                $date = $data['effective_date'];
                $currency = $data['currency'];
                $lines = $this->prepare($workspace, $kind, $data);
            }
            $id = (string) Str::uuid();
            $base = ['workspace_id' => $workspace, 'entry_id' => $id];
            DB::table('journal_entries')->insert(['workspace_id' => $workspace, 'id' => $id, 'effective_date' => $date, 'currency' => $currency, 'idempotency_key' => $key, 'payload_hash' => $hash, 'reversal_of' => $reversal, 'replacement_of' => $replacement]);
            DB::table('transactions')->insert($base + ['kind' => $kind->value, 'note' => $data['note'] ?? null]);
            $sum = 0;
            foreach ($lines as [$ledger,$minor]) {
                $sum += $minor;
                DB::table('journal_lines')->insert($base + ['ledger_id' => $ledger, 'currency' => $currency, 'signed_minor' => $minor]);
            }
            abort_if(count($lines) < 2 || $sum !== 0, 422);
            foreach ($data['tags'] ?? [] as $tag) {
                if (! DB::table('tags')->where(['workspace_id' => $workspace, 'id' => $tag])->whereNull('archived_at')->exists()) {
                    self::invalid('tags');
                }
                DB::table('transaction_tags')->insert($base + ['tag_id' => $tag]);
            }
            if ($file) {
                DB::table('attachments')->insert($base + ['mime' => $file->getMimeType(), 'content' => base64_encode($file->get())]);
            }
            $entries->where('id', $id)->update(['status' => 'posted']);
            Audit::record($actor, 'journal.'.$kind->value, subject: $id);

            return $id;
        }, 3);
    }

    /** @param array<string,mixed> $data
     * @return list<array{string,int}>
     */
    private function prepare(string $workspace, Kind $kind, array $data): array
    {
        $currency = $data['currency'];
        $digits = DB::table('currencies')->where('code', $currency)->value('exponent');
        $amount = Money::minor($data['amount'], $digits);
        $ids = [$data['account_id']];
        if ($kind === Kind::Transfer) {
            $ids[] = $data['to_id'];
        }
        $accounts = DB::table('accounts')->where('workspace_id', $workspace)->whereNull('archived_at')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        if (count($accounts) !== count($ids)) {
            self::invalid('account_id');
        }
        foreach ($ids as $id) {
            if (! isset($accounts[$id]) || $accounts[$id]->currency !== $currency) {
                self::invalid('currency');
            }
        }
        $source = $accounts[$ids[0]];
        $map = static function (string $nature, ?string $account = null, ?string $category = null) use ($workspace, $currency): string {
            $fields = ['workspace_id' => $workspace, 'currency' => $currency, 'nature' => $nature, 'account_id' => $account, 'category_id' => $category];
            $id = DB::table('ledger_accounts')->where($fields)->value('id');
            if (! $id) {
                $id = (string) Str::uuid();
                DB::table('ledger_accounts')->insert($fields + ['id' => $id]);
            }

            return $id;
        };
        $account = $map($source->nature, $source->id);
        if ($kind === Kind::Opening) {
            $active = DB::table('postings as p')->join('transactions as t', 'p.entry_id', '=', 't.entry_id')->where('p.workspace_id', $workspace)->where('p.account_id', $source->id)->where('t.kind', 'opening')->whereNotIn('p.entry_id', DB::table('journal_entries')->where('workspace_id', $workspace)->whereNotNull('reversal_of')->select('reversal_of'))->exists();
            abort_if($active, 409);
            $value = $source->nature === 'liability' ? -$amount : $amount;

            return [[$account, $value], [$map('equity'), -$value]];
        }
        if ($kind === Kind::Transfer) {
            $to = $accounts[$ids[1]];

            // Internal transfer fees share the same journal and reversal.
            $lines = [[$account, -$amount], [$map($to->nature, $to->id), $amount]];
            foreach ($data['charges'] ?? [] as $charge) {
                $category = $charge['category_id'];
                if (! DB::table('categories')->where(['workspace_id' => $workspace, 'id' => $category])->whereNull('archived_at')->exists()) {
                    self::invalid('charges');
                }
                $value = Money::minor($charge['amount'], $digits);
                $amount += $value;
                if ($amount > 999999999999999999) {
                    self::invalid('charges');
                }
                $lines[] = [$map('expense', null, $category), $value];
            }
            $lines[0][1] = -$amount;

            return $lines;
        }
        $sign = $kind === Kind::Expense ? -1 : 1;
        $lines = [[$account, $sign * $amount]];
        $remaining = $amount;
        foreach ($data['splits'] as $part) {
            $category = $part['category_id'];
            if (! DB::table('categories')->where(['workspace_id' => $workspace, 'id' => $category])->whereNull('archived_at')->exists()) {
                self::invalid('splits');
            }
            $value = Money::minor($part['amount'], $digits);
            if ($value > $remaining) {
                self::invalid('splits');
            }
            $remaining -= $value;
            $lines[] = [$map($kind === Kind::Income ? 'income' : 'expense', null, $category), -$sign * $value];
        }
        if ($remaining !== 0) {
            self::invalid('splits');
        }

        return $lines;
    }

    private static function invalid(string $field): never
    {
        throw ValidationException::withMessages([$field => 'invalid']);
    }
}
