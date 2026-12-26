<?php

namespace Tests\Modules;

use App\Domain\Recurring\Schedules;
use Illuminate\Support\Facades\DB;

final class RecurringTest extends ModuleCase
{
    private function create(array $changes = []): array
    {
        $data = $changes + ['action' => 'create', 'kind' => 'expense', 'anchor' => now('Asia/Kuala_Lumpur')->toDateString(), 'name' => 'Rent', 'frequency' => 'monthly', 'account_id' => $this->account, 'category_id' => $this->category, 'amount' => '100', 'currency' => 'MYR'];
        $this->postJson('/recurring', $data)->assertNoContent();

        return $data;
    }

    public function test_clamp_and_leap_anchor(): void
    {
        $this->assertSame('2024-02-29', Schedules::advance('2024-01-31', '2024-01-31', 'monthly'));
        $this->assertSame('2024-03-31', Schedules::advance('2024-01-31', '2024-02-29', 'monthly'));
        $this->assertSame('2025-02-28', Schedules::advance('2024-02-29', '2024-02-29', 'yearly'));
        $this->assertSame('2028-02-29', Schedules::advance('2024-02-29', '2027-02-28', 'yearly'));
        $this->assertSame('2025-01-07', Schedules::advance('2024-12-31', '2024-12-31', 'weekly'));
    }

    public function test_manual_confirmation_pause_replay_and_future_edit(): void
    {
        $data = $this->create();
        app(Schedules::class)->catchUp();
        $row = DB::table('recurring_occurrences')->where('workspace_id', $this->ws)->firstOrFail();
        $this->assertSame('pending', $row->status);
        $this->assertDatabaseMissing('journal_entries', ['workspace_id' => $this->ws]);
        $this->postJson('/recurring', ['action' => 'pause', 'id' => $row->schedule_id])->assertNoContent();
        $confirm = ['action' => 'confirm', 'id' => $row->id];
        $this->postJson('/recurring', $confirm)->assertConflict();
        $this->postJson('/recurring', ['action' => 'resume', 'id' => $row->schedule_id])->assertNoContent();
        $this->postJson('/recurring', $confirm)->assertNoContent();
        $this->postJson('/recurring', $confirm)->assertNoContent();
        $this->postJson('/recurring', ['action' => 'edit', 'id' => $row->schedule_id, 'anchor' => now()->addDays(3)->toDateString(), 'amount' => '135'] + $data)->assertNoContent();
        $this->assertSame(1, DB::table('journal_entries')->where('workspace_id', $this->ws)->count());
        $this->assertDatabaseHas('postings', ['workspace_id' => $this->ws, 'signed_minor' => 10000]);
        $this->get('/recurring')->assertInertia(fn ($p) => $p->component('recurring')->has('templates.0.preview', 3)->where('templates.0.amount_minor', '13500'));
        $this->loginOwner('other');
        $this->postJson('/recurring', $confirm)->assertNotFound();
    }

    public function test_bounded_backlog_failure_retry_and_skip(): void
    {
        $this->create(['automatic' => true, 'anchor' => now()->subDays(10)->toDateString(), 'frequency' => 'daily']);
        $this->deleteJson('/accounts/'.$this->account)->assertOk();
        app(Schedules::class)->catchUp();
        $failed = DB::table('recurring_occurrences')->where(['workspace_id' => $this->ws, 'status' => 'failed']);
        $this->assertSame(5, $failed->count());
        $id = $failed->value('id');
        $this->postJson('/recurring', ['action' => 'confirm', 'id' => $id])->assertNoContent();
        $this->postJson('/recurring', ['action' => 'skip', 'id' => $id])->assertNoContent();
        $this->assertSame(4, $failed->count());
        $this->assertDatabaseMissing('journal_entries', ['workspace_id' => $this->ws]);
    }
}
