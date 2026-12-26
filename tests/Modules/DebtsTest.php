<?php

namespace Tests\Modules;

use App\Domain\Debts\Amortization;
use App\Domain\Ledger\Post;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DebtsTest extends ModuleCase
{
    public function test_rounding_and_month_anchor(): void
    {
        $this->assertSame(0, Amortization::interest(50, 1200));
        $this->assertSame(2, Amortization::interest(150, 1200));
        $plan = (new Amortization)->plan(100, 0, 3, '2024-01-31');
        $this->assertSame([34, 34, 32], array_column($plan, 'amount'));
        $this->assertSame(['2024-01-31', '2024-02-29', '2024-03-31'], array_column($plan, 'due_date'));
    }

    public function test_partial_extra_and_reversal(): void
    {
        $loan = $this->addAccount('House', 'liability');
        $id = (string) Str::uuid();
        $this->submit('debts', ['action' => 'create', 'account_id' => $loan, 'amount' => '100', 'rate' => 400, 'months' => 12, 'date' => '2024-01-01', 'due' => '2024-02-01'], $id)->assertNoContent();
        $this->get('/debts')->assertOk();
        $this->submit('debts', ['action' => 'override', 'id' => $id, 'installment' => DB::table('loan_installments')->where('loan_id', $id)->value('id'), 'amount' => '4', 'date' => '2024-02-02'])->assertNoContent();
        $this->assertSame(1, DB::table('journal_entries')->where('workspace_id', $this->ws)->count());
        $pay = ['action' => 'pay', 'account_id' => $this->account, 'category_id' => $this->category, 'id' => $id, 'date' => '2024-02-01'];
        $this->submit('debts', $pay + ['amount' => '4', 'fee' => '1', 'interest' => '2'])->assertNoContent();
        $entry = DB::table('loan_payments')->where('loan_id', $id)->value('entry_id');
        $this->submit('debts', $pay + ['amount' => '50'])->assertNoContent();
        $this->submit('debts', $pay + ['amount' => '47'])->assertStatus(409);
        $sum = fn ($key, $value) => (int) DB::table('postings')->where('workspace_id', $this->ws)->where($key, $value)->sum('signed_minor');
        $this->assertSame(-4600, $sum('account_id', $loan));
        $this->assertSame(-5700, $sum('account_id', $this->account));
        $this->assertSame(300, $sum('nature', 'expense'));
        app(Post::class)->execute($this->owner, ['key' => (string) Str::uuid(), 'kind' => 'reversal', 'reversal_of' => $entry]);
        $this->assertSame(-5000, $sum('account_id', $loan));
        $this->assertSame(0, $sum('nature', 'expense'));
        $this->loginOwner('other');
        $this->submit('debts', $pay + ['amount' => '1'])->assertNotFound();
    }
}
