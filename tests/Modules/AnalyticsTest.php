<?php

namespace Tests\Modules;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class AnalyticsTest extends ModuleCase
{
    public function test_ratios_drilldown_mixed_currencies_and_projection(): void
    {
        $this->travelTo(Carbon::parse('2023-12-31 16:05 UTC'));
        foreach ([['expense', '20'], ['income', '100'], ['refund', '5'], ['expense', '10']] as [$kind,$amount]) {
            $id = $this->submit('transactions', compact('kind', 'amount') + ['effective_date' => '2024-02-29', 'account_id' => $this->account, 'currency' => 'MYR', 'splits' => [['amount' => $amount, 'category_id' => $this->category]]])->assertOk()->json('id');
        }
        $this->submit('transactions', ['kind' => 'reversal', 'reversal_of' => $id])->assertOk();
        $this->submit('transactions', ['kind' => 'transfer', 'amount' => '500', 'currency' => 'MYR', 'account_id' => $this->account, 'to_id' => $this->addAccount('B'), 'effective_date' => '2024-02-29'])->assertOk();
        $this->submit('transactions', ['kind' => 'opening', 'amount' => '12', 'currency' => 'USD', 'account_id' => $this->addAccount('USD', 'cash', 'USD'), 'effective_date' => '2024-02-29'])->assertOk();
        $this->get('/analytics?category='.$this->category)->assertInertia(fn ($p) => $p->component('analytics')->where('year', 2024)->where('rows.0.net', '8500')->where('rows.0.expense_ratio', '15.0')->where('rows.1.savings_rate', '85.0')->where('rows.1.selected', '1500')->where('rows.2.currency', 'USD')->where('rows.2.savings_rate', null));
        $this->submit('analytics', ['year' => 2024, 'currency' => 'MYR', 'income' => '-10', 'expense' => '5'])->assertJsonPath('projection.net', '7000');
        $this->assertSame(7, DB::table('journal_entries')->where('workspace_id', $this->ws)->count());
        $this->loginOwner('other');
        $this->get('/analytics?category='.$this->category)->assertNotFound();
    }
}
