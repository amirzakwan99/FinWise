<?php

namespace Tests\Modules;

use App\Domain\Ledger\Post;
use App\Domain\Reports\ExportReport;
use App\Domain\Reports\ReportWriter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

final class ReportsTest extends ModuleCase
{
    private function requestReport(string $format, string $kind = 'transactions'): string
    {
        $id = (string) Str::uuid();
        $this->submit('reports', ['action' => 'export', 'kind' => $kind, 'format' => $format, 'confirmed' => 'yes', 'account_id' => $this->account, 'start_date' => '2024-01-01', 'end_date' => '2024-01-31'], $id)->assertNoContent();
        (new ExportReport($id))->handle(app(ReportWriter::class));

        return $id;
    }

    public function test_exact_exports_formula_defense_and_summary(): void
    {
        Queue::fake();
        Storage::fake('local');
        $other = $this->addAccount('Excluded');
        foreach ([[$this->account, '2024-01-31', '1234567890123456.78'], [$other, '2024-01-31', '10'], [$this->account, '2024-02-01', '7']] as [$account,$date,$amount]) {
            app(Post::class)->execute($this->owner, ['key' => (string) Str::uuid(), 'kind' => 'income', 'currency' => 'MYR', 'account_id' => $account, 'effective_date' => $date, 'amount' => $amount, 'note' => ' =1+1', 'splits' => [['amount' => $amount, 'category_id' => $this->category]]]);
        }
        $csv = $this->requestReport('csv');
        $body = $this->get('/reports/'.$csv)->assertOk()->streamedContent();
        $this->assertStringContainsString("' =1+1", $body);
        $this->assertStringContainsString('1234567890123456.78', $body);
        $this->assertSame(2, substr_count($body, "\n"));
        $xlsx = $this->requestReport('xlsx');
        $zip = new ZipArchive;
        $this->assertTrue($zip->open(Storage::disk('local')->path("reports/$xlsx.xlsx")));
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('1234567890123456.78', $sheet);
        $this->assertStringNotContainsString('<f>', $sheet);
        $zip->close();
        $pdf = $this->requestReport('pdf', 'accounts');
        $this->assertStringStartsWith('%PDF-', $this->get('/reports/'.$pdf)->assertOk()->streamedContent());
        $summary = json_decode(DB::table('report_exports')->where('id', $pdf)->value('summary'), true);
        $this->assertSame('1234567890123456.78', $summary[0]['net']);
        $this->assertSame(1, $summary[0]['entries']);
        $this->get('/reports')->assertOk();
        $this->loginOwner('other');
        $this->get('/reports/'.$csv)->assertNotFound();
    }

    public function test_failed_job_retry_duplicate_and_expiry(): void
    {
        Queue::fake();
        Storage::fake('local');
        $id = $this->requestReport('csv', 'accounts');
        $job = new ExportReport($id);
        DB::table('report_exports')->where('id', $id)->update(['status' => 'queued']);
        $job->failed(null);
        $this->submit('reports', ['action' => 'retry', 'confirmed' => 'yes', 'id' => $id])->assertNoContent();
        $job->handle(app(ReportWriter::class));
        $job->handle(app(ReportWriter::class));
        $this->get('/reports/'.$id)->assertOk();
        DB::table('report_exports')->where('id', $id)->update(['expires_at' => now()->subMinute()]);
        $this->get('/reports/'.$id)->assertNotFound();
        ExportReport::purge();
        Storage::disk('local')->assertMissing("reports/$id.csv");
        $this->assertDatabaseMissing('report_exports', ['id' => $id]);
    }
}
