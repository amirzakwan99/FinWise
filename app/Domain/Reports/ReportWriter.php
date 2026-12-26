<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\DB;
use League\Csv\Writer as Csv;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;

final class ReportWriter
{
    private function decimal(string $minor, int $digits): string
    {
        $abs = str_pad(ltrim($minor, '-'), $digits + 1, '0', STR_PAD_LEFT);

        return (str_starts_with($minor, '-') ? '-' : '').($digits ? substr($abs, 0, -$digits).'.'.substr($abs, -$digits) : $abs);
    }

    private function safe(string $text): string
    {
        return preg_match('/^[\p{Z}\p{C}]*[=+\-@＝＋－＠\t\r\n]/u', $text) ? "'".$text : $text;
    }

    /** @return list<object> */
    public function write(\stdClass $r, string $file): array
    {
        $query = DB::table('postings as p')->join('accounts as a', 'a.id', '=', 'p.account_id')->join('transactions as t', 't.entry_id', '=', 'p.entry_id')->where('p.workspace_id', $r->workspace_id)->whereBetween('p.effective_date', [$r->start_date, $r->end_date]);
        if ($r->account_id) {
            $query->where('p.account_id', $r->account_id);
        }
        $digits = DB::table('currencies')->pluck('exponent', 'code');
        if ($r->format === 'pdf') {
            $summary = $query->selectRaw('p.currency,count(*) as entries,sum(greatest(p.signed_minor,0))::text debits,(-sum(least(p.signed_minor,0)))::text credits,sum(p.signed_minor)::text net')->groupBy('p.currency')->orderBy('p.currency')->get()->values()->all();
            foreach ($summary as $row) {
                foreach (['debits', 'credits', 'net'] as $field) {
                    $row->$field = $this->decimal($row->$field, $digits[$row->currency]);
                }
            }
            $options = new Options;
            $options->setIsRemoteEnabled(false);
            $options->setIsPhpEnabled(false);
            $options->setIsJavascriptEnabled(false);
            $pdf = new Dompdf($options);
            $pdf->loadHtml(view('report', ['report' => $r, 'summary' => $summary])->render());
            $pdf->render();
            if (! file_put_contents($file, $pdf->output())) {
                throw new RuntimeException('PDF unavailable');
            }

            return array_values($summary);
        }
        if ($r->kind === 'networth') {
            $query = DB::table('worth_snapshots')->where('workspace_id', $r->workspace_id)->whereBetween('as_of', [$r->start_date, $r->end_date])->selectRaw('as_of,covered,item_count,target as currency,total::text as minor')->orderBy('as_of');
            $headers = ['Date', 'Covered', 'Items', 'Currency', 'Covered total'];
        } elseif ($r->kind === 'accounts') {
            $query->selectRaw('a.name,a.nature,p.currency,sum(p.signed_minor)::text as minor')->groupBy('a.id', 'p.currency')->orderBy('a.name')->orderBy('a.id');
            $headers = ['Account', 'Nature', 'Currency', 'Movement'];
        } else {
            $query->selectRaw('p.effective_date,p.entry_id,t.kind,a.name,t.note,p.currency,p.signed_minor::text as minor')->orderBy('p.effective_date')->orderBy('p.entry_id')->orderBy('a.id');
            $headers = ['Date', 'Entry', 'Type', 'Account', 'Note', 'Currency', 'Movement'];
        }
        $xlsx = null;
        if ($r->format === 'xlsx') {
            $xlsx = new Writer;
            $xlsx->openToFile($file);
            $append = static fn (array $cells) => $xlsx->addRow(Row::fromValues($cells, detectFormulas: false));
        } else {
            $csv = Csv::from($file, 'w');
            $csv->setEscape('');
            $append = static fn (array $cells) => $csv->insertOne($cells);
        }
        try {
            $append($headers);
            // Server-side cursor keeps one consistent result and bounds PDO buffering.
            DB::statement('DECLARE report_rows NO SCROLL CURSOR FOR '.$query->toSql(), $query->getBindings());
            while ($rows = DB::select('FETCH FORWARD 250 FROM report_rows')) {
                foreach ($rows as $row) {
                    $amount = $this->decimal($row->minor, $digits[$row->currency]);
                    $append(match ($r->kind) {
                        'accounts' => [$this->safe($row->name), $row->nature, $row->currency, $amount],
                        'networth' => [$row->as_of, (string) $row->covered, (string) $row->item_count, $row->currency, $amount],
                        default => [$row->effective_date, $row->entry_id, $row->kind, $this->safe($row->name), $this->safe($row->note ?? ''), $row->currency, $amount]
                    });
                }
            }
            DB::statement('CLOSE report_rows');
        } finally {
            $xlsx?->close();
        }

        return [];
    }
}
