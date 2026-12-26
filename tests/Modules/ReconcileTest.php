<?php

namespace Tests\Modules;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class ReconcileTest extends ModuleCase
{
    public function test_statement_clear_reversal_review_and_adjustment(): void
    {
        $this->get('/imports')->assertNotFound();
        $this->travelTo(Carbon::parse('2024-02-29 16:01 UTC'));
        $date = '2024-02-29';
        $id = $this->submit('transactions', ['kind' => 'opening', 'account_id' => $this->account, 'currency' => 'MYR', 'amount' => '10', 'effective_date' => $date])->assertOk()->json('id');
        $this->submit('reconcile', ['action' => 'create', 'opening' => '0', 'closing' => '10.00', 'start_date' => $date, 'end_date' => $date, 'account_id' => $this->account])->assertNoContent();
        $s = DB::table('reconciliations')->where('workspace_id', $this->ws)->value('id');
        $this->submit('reconcile', ['action' => 'finalize', 'id' => $s])->assertConflict();
        foreach ([1, 2] as $i) {
            $this->submit('reconcile', ['action' => 'clear', 'id' => $s, 'entry_id' => $id])->assertNoContent();
        }
        $this->get('/reconcile')->assertInertia(fn ($p) => $p->component('reconcile')->where('today', '2024-03-01')->where('s.discrepancy', '0')->where('items.data.0.cleared', true));
        $this->submit('reconcile', ['action' => 'finalize', 'id' => $s])->assertNoContent();
        $this->submit('reconcile', ['action' => 'unclear', 'id' => $s, 'entry_id' => $id])->assertConflict();
        $reverse = $this->submit('transactions', ['kind' => 'reversal', 'reversal_of' => $id])->assertOk()->json('id');
        $this->get('/reconcile')->assertInertia(fn ($p) => $p->where('s.review', true));
        $this->submit('reconcile', ['action' => 'reopen', 'id' => $s])->assertNoContent();
        $new = DB::table('reconciliations')->where('reopened_from', $s)->value('id');
        $this->submit('reconcile', ['action' => 'finalize', 'id' => $new])->assertConflict();
        $this->submit('reconcile', ['action' => 'clear', 'id' => $new, 'entry_id' => $reverse])->assertNoContent();
        $this->submit('reconcile', ['action' => 'adjust', 'id' => $new, 'approved' => '1000', 'category_id' => $this->category])->assertNoContent();
        $this->submit('reconcile', ['action' => 'finalize', 'id' => $new])->assertNoContent();
        $this->assertSame(2, DB::table('reconciliation_closures')->where('workspace_id', $this->ws)->count());
    }
}
