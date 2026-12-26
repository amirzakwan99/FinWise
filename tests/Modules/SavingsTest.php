<?php

namespace Tests\Modules;

use Illuminate\Support\Facades\DB;

final class SavingsTest extends ModuleCase
{
    public function test_allocation_link_reversal_and_shortfall(): void
    {
        $this->get('/budgets')->assertNotFound();
        $this->get('/commitments')->assertNotFound();
        $create = ['action' => 'create', 'currency' => 'MYR', 'account_id' => $this->account, 'name' => 'Holiday', 'deadline' => now()->toDateString(), 'amount' => '100'];
        $this->submit('savings', ['currency' => 'JPY'] + $create)->assertUnprocessable();
        $this->submit('savings', ['deadline' => '0000-00-00'] + $create)->assertUnprocessable();
        $this->submit('savings', $create)->assertNoContent();
        $id = DB::table('savings_goals')->where('workspace_id', $this->ws)->value('id');
        $this->submit('savings', compact('id') + ['action' => 'allocate', 'amount' => '35'])->assertNoContent();
        $this->submit('savings', compact('id') + ['action' => 'withdraw', 'amount' => '5'])->assertNoContent();
        $this->assertDatabaseMissing('journal_entries', ['workspace_id' => $this->ws]);
        $this->get('/savings')->assertInertia(fn ($p) => $p->component('savings')->where('goals.0.gap', '3000')->where('goals.0.monthly', '7000'));
        $entry = $this->submit('transactions', ['kind' => 'transfer', 'amount' => '70', 'account_id' => $this->addAccount('Bank'), 'to_id' => $this->account, 'currency' => 'MYR', 'effective_date' => now()->toDateString()])->assertOk()->json('id');
        $link = ['id' => $id, 'action' => 'link', 'entry_id' => $entry];
        $this->submit('savings', $link)->assertNoContent();
        $this->submit('savings', $link)->assertConflict();
        $this->get('/savings')->assertInertia(fn ($p) => $p->where('goals.0.remaining', '0')->has('history.data', 3));
        $this->submit('transactions', ['kind' => 'reversal', 'reversal_of' => $entry])->assertOk();
        $this->get('/savings')->assertInertia(fn ($p) => $p->where('goals.0.allocated', '3000'));
        $this->submit('savings', ['action' => 'archive', 'id' => $id])->assertConflict();
        $this->submit('savings', ['action' => 'allocate', 'id' => $id, 'amount' => '70'])->assertNoContent();
        $this->submit('savings', ['action' => 'archive', 'id' => $id])->assertNoContent();
        $this->get('/dashboard')->assertInertia(fn ($p) => $p->where('goalCount', 0));
        $this->loginOwner('other');
        $this->get('/savings')->assertInertia(fn ($p) => $p->has('goals', 0));
    }
}
