<?php

namespace Tests\Modules;

use App\Domain\Imports\CommitRows;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

final class ImportsTest extends ModuleCase
{
    private function preview(string $rows, string $format = 'Y-m-d'): string
    {
        $this->submit('imports', ['action' => 'preview', 'file' => UploadedFile::fake()->createWithContent('test.csv', "\xef\xbb\xbfDate;Amount;Currency;ID\n".$rows), 'date' => 'Date', 'amount' => 'Amount', 'currency' => 'Currency', 'source' => 'ID', 'format' => $format, 'account_id' => $this->account, 'category_id' => $this->category, 'template' => 'Synthetic'])->assertNoContent();

        return DB::table('import_batches')->where('workspace_id', $this->ws)->value('id');
    }

    public function test_review_duplicate_commit_undo_and_isolation(): void
    {
        config(['queue.default' => 'sync']);
        $batch = $this->preview("13/02/2024;-12.00;MYR;a\n13/02/2024;-12;MYR;b\n01/02/2024;100;MYR;c\n20/02/2024;30;MYR;d\nbad\n22/02/2024;1;JPY;z\n", 'd/m/Y');
        $this->assertDatabaseMissing('journal_entries', ['workspace_id' => $this->ws]);
        $this->get('/imports')->assertInertia(fn ($p) => $p->component('imports')->where('counts.review', 3)->where('counts.invalid', 2)->where('counts.ready', 1)->has('templates', 1));
        foreach ([1, 2] as $i) {
            $this->submit('imports', ['id' => $batch, 'action' => 'commit'])->assertNoContent();
        }
        $this->assertSame(1, DB::table('journal_entries')->where('workspace_id', $this->ws)->count());
        $ids = DB::table('import_rows')->where(['workspace_id' => $this->ws, 'issue' => 'duplicate'])->pluck('id');
        foreach ($ids as $id) {
            $this->submit('imports', compact('id') + ['action' => 'accept'])->assertNoContent();
        }
        $this->assertSame(3, DB::table('journal_entries')->where('workspace_id', $this->ws)->count());
        foreach ([1, 2] as $i) {
            $this->submit('imports', ['id' => $ids[0], 'action' => 'undo'])->assertNoContent();
        }
        $this->assertSame(4, DB::table('journal_entries')->where('workspace_id', $this->ws)->count());
        $this->loginOwner('foreign');
        $this->submit('imports', ['id' => $batch, 'action' => 'commit'])->assertNotFound();
    }

    public function test_post_failure_and_manual_retry(): void
    {
        config(['queue.default' => 'sync']);
        $batch = $this->preview("2024-02-29;-20;MYR;xx\n");
        $this->deleteJson('/accounts/'.$this->account)->assertOk();
        $this->submit('imports', ['action' => 'commit', 'id' => $batch])->assertNoContent();
        $row = DB::table('import_rows')->where('batch_id', $batch)->firstOrFail();
        $this->assertSame('failed', $row->status);
        $this->submit('imports', ['action' => 'retry', 'id' => $row->id])->assertNoContent();
        $this->assertDatabaseMissing('journal_entries', ['workspace_id' => $this->ws]);
    }

    public function test_ten_thousand_row_stream_and_queue_bounds(): void
    {
        Queue::fake();
        $start = memory_get_usage(true);
        $csv = '';
        for ($i = 1; $i <= 10000; $i++) {
            $csv .= "2024-02-29;-$i;MYR;$i\n";
        }
        $batch = $this->preview($csv);
        $this->assertSame(10000, DB::table('import_rows')->where('batch_id', $batch)->count());
        $this->submit('imports', ['action' => 'commit', 'id' => $batch])->assertNoContent();
        Queue::assertPushed(CommitRows::class, 200);
        $this->assertLessThan(128 * 1024 * 1024, memory_get_peak_usage(true) - $start);
    }
}
