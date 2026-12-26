<?php

namespace Tests\Modules;

use Illuminate\Support\Facades\DB;

final class CommitmentsTest extends ModuleCase
{
    public function test_partial_link_no_double_spend_and_reversal(): void
    {
        $this->get('/recurring')->assertNotFound();
        $create = ['action' => 'create', 'name' => 'Rent', 'kind' => 'rent', 'currency' => 'MYR', 'amount' => '100', 'due_date' => '2024-02-29'];
        $this->submit('commitments', $create)->assertNoContent();
        $this->assertDatabaseMissing('journal_entries', ['workspace_id' => $this->ws]);
        $id = DB::table('commitments')->where('workspace_id', $this->ws)->value('id');
        $pay = ['action' => 'pay', 'id' => $id, 'amount' => '40', 'account_id' => $this->account, 'category_id' => $this->category, 'date' => '2024-02-29'];
        $this->submit('commitments', $pay)->assertNoContent();
        $entry = DB::table('commitment_payments')->where('workspace_id', $this->ws)->value('entry_id');
        $this->submit('commitments', ['entry_id' => $entry] + $pay)->assertConflict();
        $this->get('/commitments')->assertInertia(fn ($p) => $p->component('commitments')->where('items.data.0.remaining', '6000')->where('items.data.0.status', 'overdue'));
        $this->submit('transactions', ['kind' => 'reversal', 'reversal_of' => $entry])->assertOk();
        $this->get('/commitments')->assertInertia(fn ($p) => $p->where('items.data.0.remaining', '10000'));
        $existing = $this->submit('transactions', ['kind' => 'expense', 'account_id' => $this->account, 'amount' => '100', 'currency' => 'MYR', 'effective_date' => '2024-03-01', 'splits' => [['category_id' => $this->category, 'amount' => '100']]])->assertOk()->json('id');
        $this->submit('commitments', ['action' => 'pay', 'id' => $id, 'amount' => '100', 'entry_id' => $existing])->assertNoContent();
        $this->assertSame(3, DB::table('journal_entries')->where('workspace_id', $this->ws)->count());
        $this->get('/commitments')->assertInertia(fn ($p) => $p->where('items.data.0.status', 'paid'));
    }

    public function test_cancel_scope(): void
    {
        $this->submit('commitments', ['action' => 'create', 'name' => 'Gym', 'kind' => 'subscription', 'currency' => 'MYR', 'amount' => '12', 'due_date' => '2032-02-29'])->assertNoContent();
        $id = DB::table('commitments')->where('workspace_id', $this->ws)->value('id');
        $this->submit('commitments', ['id' => $id, 'action' => 'cancel'])->assertNoContent();
        $this->submit('commitments', ['action' => 'pay', 'id' => $id, 'entry_id' => $id, 'amount' => '1'])->assertConflict();
        $this->loginOwner('other');
        $this->submit('commitments', ['id' => $id, 'action' => 'cancel'])->assertNotFound();
    }
}
