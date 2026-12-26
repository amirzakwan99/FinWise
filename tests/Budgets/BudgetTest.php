<?php

namespace Tests\Budgets;

use App\Domain\Identity\CreateUser;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class BudgetTest extends TestCase
{
    use DatabaseTransactions;

    private string $workspace;

    private string $category;

    private string $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->assertTrue(config('features.budgets'));
        $this->getJson('/budgets')->assertUnauthorized();
        $user = app(CreateUser::class)->provision(['name' => 'Budget', 'email' => 'budget@example.test', 'password' => 'example word sequence', 'password_confirmation' => 'example word sequence'], true);
        $this->actingAs($user);
        $this->workspace = $user->personalWorkspace()->id;
        $this->category = DB::table('categories')->where('workspace_id', $this->workspace)->where('name', 'Food')->value('id');
        $this->account = $this->postJson('/accounts', ['name' => 'Cash', 'currency' => 'MYR', 'kind' => 'cash'])->assertOk()->json('id');
    }

    private function limit(array $changes = [])
    {
        return $this->postJson('/budgets', $changes + ['month' => '2024-02', 'currency' => 'MYR', 'amount' => '100', 'carry' => 'off', 'revision' => 0, 'category_id' => $this->category]);
    }

    private function postAmount(string $amount, string $kind = 'expense', string $date = '2024-02-29', ?array $splits = null): string
    {
        return $this->postJson('/transactions', ['kind' => $kind, 'currency' => 'MYR', 'amount' => $amount, 'effective_date' => $date, 'account_id' => $this->account, 'splits' => $splits ?? [['category_id' => $this->category, 'amount' => $amount]]], ['Idempotency-Key' => (string) Str::uuid()])->assertOk()->json('id');
    }

    private function budgetStatus(string $month = '2024-02'): object
    {
        return DB::table('budget_status')->where(['workspace_id' => $this->workspace, 'period' => $month.'-01', 'category_id' => $this->category])->firstOrFail();
    }

    public function test_month_boundary_refunds_and_live_warnings(): void
    {
        $this->travelTo(Carbon::parse('2024-01-31 16:01 UTC'));
        $this->limit()->assertOk();
        $this->postAmount('500', 'expense', '2024-01-31');
        $this->postAmount('500', 'expense', '2024-03-01');
        $this->postAmount('500', 'income');
        $this->postAmount('120');
        $this->assertSame('over', $this->budgetStatus()->warning);
        $id = $this->postAmount('30', 'refund');
        $this->get('/budgets')->assertOk()->assertInertia(fn ($p) => $p->component('budgets')->where('month', '2024-02')->where('budgetsEnabled', true)->where('rows.0.used_minor', '9000')->where('rows.0.remaining_minor', '1000')->where('rows.0.warning', null));
        $this->postJson('/transactions', ['kind' => 'reversal', 'reversal_of' => $id], ['Idempotency-Key' => (string) Str::uuid()])->assertOk();
        $this->assertSame('over', $this->budgetStatus()->warning);
        $this->postAmount('20', 'refund');
        $this->assertSame('reached', $this->budgetStatus()->warning);
    }

    public function test_snapshot_is_explicit_frozen_refreshable_and_capped(): void
    {
        $this->limit()->assertOk();
        $this->postAmount('80');
        $march = ['month' => '2024-03', 'carry' => 'refresh'];
        $this->limit($march)->assertOk();
        $this->assertSame(2000, $this->budgetStatus('2024-03')->carry_minor);
        $this->postAmount('30', 'refund');
        $this->limit(['revision' => 1, 'amount' => '101', 'carry' => 'keep'] + $march)->assertOk();
        $this->assertSame(2000, $this->budgetStatus('2024-03')->carry_minor);
        $this->limit(['revision' => 2] + $march)->assertOk();
        $this->assertSame(5000, $this->budgetStatus('2024-03')->carry_minor);
        $this->postAmount('100', 'refund');
        $this->limit(['revision' => 3] + $march)->assertOk();
        $this->assertSame(10000, $this->budgetStatus('2024-03')->carry_minor);
        $this->limit(['revision' => 4, 'carry' => 'off'] + $march)->assertOk();
        $this->assertNull($this->budgetStatus('2024-03')->snapshot_at);
        $this->assertSame(0, $this->budgetStatus('2024-03')->carry_minor);
        $this->assertSame(3, DB::table('journal_entries')->where('workspace_id', $this->workspace)->count());
    }

    public function test_budget_writes_leave_session_security_throttle_available(): void
    {
        for ($revision = 0; $revision < 7; $revision++) {
            $this->limit(['revision' => $revision, 'amount' => (string) (100 + $revision)])->assertOk();
        }
        $this->deleteJson('/user/sessions', ['current_password' => 'example word sequence'])->assertNoContent();
    }

    public function test_year_boundary_missing_and_overspent_sources(): void
    {
        $this->limit(['month' => '2023-12', 'carry' => 'refresh'])->assertOk();
        $this->assertSame(0, $this->budgetStatus('2023-12')->carry_minor);
        $this->postAmount('75', 'expense', '2023-12-31');
        $this->limit(['month' => '2024-01', 'carry' => 'refresh'])->assertOk();
        $this->assertSame(2500, $this->budgetStatus('2024-01')->carry_minor);
        $this->postAmount('150', 'expense', '2024-01-01');
        $this->limit(['carry' => 'refresh'])->assertOk();
        $this->assertSame(0, $this->budgetStatus()->carry_minor);
        $this->limit(['revision' => 1, 'amount' => '125'])->assertOk();
        $this->limit(['revision' => 1, 'amount' => '130'])->assertConflict();
        $this->assertSame(12500, $this->budgetStatus()->limit_minor);
    }

    public function test_disjoint_parent_child_splits_and_archive(): void
    {
        $child = $this->postJson('/categories', ['name' => 'Meals', 'parent_id' => $this->category])->assertOk()->json('id');
        $this->limit()->assertOk();
        $this->limit(['category_id' => $child])->assertOk();
        $this->postAmount('55', 'expense', '2024-02-01', [['category_id' => $this->category, 'amount' => '20'], ['category_id' => $child, 'amount' => '35']]);
        $this->deleteJson('/categories/'.$child)->assertOk();
        $this->limit(['category_id' => $child, 'revision' => 1])->assertUnprocessable();
        $this->get('/budgets?month=2024-02')->assertInertia(fn ($p) => $p->has('rows', 2)->where('rows.0.used_minor', '2000')->where('rows.1.used_minor', '3500')->where('rows.1.archived_at', fn ($value) => is_string($value)));
    }

    public function test_scope_validation_revision_and_currency_separation(): void
    {
        $this->limit()->assertOk();
        $this->limit()->assertConflict();
        $this->limit(['currency' => 'JPY', 'amount' => '1.1'])->assertUnprocessable();
        $this->limit(['currency' => 'KWD', 'amount' => '1.001'])->assertOk();
        $this->postAmount('10');
        $this->get('/budgets?month=2024-02&currency=KWD')->assertInertia(fn ($p) => $p->where('rows.0.used_minor', '0')->where('rows.0.limit_minor', '1001'));
        foreach ([['amount' => 1.5], ['amount' => '0'], ['amount' => '99999999999999999'], ['currency' => 'XXX'], ['month' => '2024-13'], ['workspace_id' => $this->workspace]] as $bad) {
            $this->limit($bad)->assertUnprocessable();
        }
        $other = app(CreateUser::class)->provision(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'example word sequence', 'password_confirmation' => 'example word sequence'], true);
        $this->actingAs($other);
        $this->limit()->assertUnprocessable();
        $this->get('/budgets?month=2024-02')->assertInertia(fn ($p) => $p->has('rows', 0));
        $this->assertSame(2, DB::table('budget_categories')->where('workspace_id', $this->workspace)->count());
    }
}
