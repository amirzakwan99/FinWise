<?php

namespace Tests\Modules;

use App\Domain\Ledger\Post;
use App\Domain\Networth\Snapshots;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class NetworthTest extends ModuleCase
{
    public function test_mixed_snapshot_missing_rates_reversal_and_recompute(): void
    {
        $post = app(Post::class);
        $entry = $post->execute($this->owner, ['kind' => 'opening', 'key' => (string) Str::uuid(), 'account_id' => $this->account, 'effective_date' => '2024-01-01', 'currency' => 'MYR', 'amount' => '100']);
        $data = ['action' => 'manual', 'date' => '2024-01-02', 'currency' => 'JPY', 'nature' => 'liability', 'amount' => '101'];
        $this->submit('networth', $data + ['name' => 'Cash'])->assertStatus(409);
        $this->submit('networth', $data + ['name' => 'Off book'])->assertNoContent();
        $save = ['action' => 'snapshot', 'target' => 'MYR', 'date' => '2024-03-01'];
        $this->submit('networth', $save)->assertNoContent();
        $snapshot = fn () => DB::table('worth_snapshots')->where(['workspace_id' => $this->ws, 'as_of' => '2024-03-01'])->first();
        $this->assertSame(1, $snapshot()->covered);
        $this->assertSame(2, $snapshot()->item_count);
        $this->submit('networth', ['action' => 'rate', 'currency' => 'JPY', 'rate' => '0.025', 'target' => 'MYR', 'date' => '2024-02-01'])->assertNoContent();
        $this->submit('networth', $save)->assertNoContent();
        $this->assertSame('9748', $snapshot()->total);
        $this->assertTrue(json_decode($snapshot()->items, true)[1]['stale']);
        $post->execute($this->owner, ['kind' => 'reversal', 'key' => (string) Str::uuid(), 'reversal_of' => $entry]);
        $this->submit('networth', $save)->assertNoContent();
        $this->assertSame('-252', $snapshot()->total);
        $this->assertSame(3, $snapshot()->version);
        app(Snapshots::class)->daily();
        app(Snapshots::class)->daily();
        $this->assertSame(2, DB::table('worth_snapshots')->where('workspace_id', $this->ws)->count());
        $this->get('/networth')->assertOk();
        $this->loginOwner('other');
        $this->get('/networth')->assertDontSee('Off book');
    }
}
