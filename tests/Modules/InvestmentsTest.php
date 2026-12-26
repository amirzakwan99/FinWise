<?php

namespace Tests\Modules;

use App\Domain\Ledger\Post;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class InvestmentsTest extends ModuleCase
{
    public function test_precision_basis_dates_and_income(): void
    {
        $id = (string) Str::uuid();
        $asset = $this->addAccount('EPF', 'asset');
        $this->submit('investments', ['action' => 'create', 'account_id' => $asset, 'kind' => 'epf'], $id)->assertNoContent();
        $trade = ['id' => $id, 'date' => '2024-02-01', 'account_id' => $this->account, 'category_id' => $this->category];
        $holding = fn ($date = '2024-02-01') => DB::selectOne('select * from holding(?,?,?)', [$this->ws, $id, $date]);
        $this->submit('investments', $trade + ['action' => 'buy', 'price' => '1', 'quantity' => '1.000000001'])->assertUnprocessable();
        foreach ([['buy', '2', '10'], ['contribution', '1', '16'], ['sell', '0.50000000', '20']] as [$action,$quantity,$price]) {
            $this->submit('investments', $trade + compact('action', 'quantity', 'price'))->assertNoContent();
        }
        $this->assertNull($holding()->market);
        $this->assertSame('2.50000000', $holding()->units);
        $this->assertSame('3000', $holding()->basis);
        $this->assertSame('400', $holding()->realized);
        $this->submit('investments', $trade + ['action' => 'sell', 'quantity' => '3', 'price' => '2'])->assertStatus(409);
        foreach (['fee' => '1', 'dividend' => '5'] as $action => $amount) {
            $this->submit('investments', $trade + compact('action', 'amount'))->assertNoContent();
        }
        $this->assertSame('500', $holding()->distributions);
        $this->assertSame(100, (int) DB::table('postings')->where(['workspace_id' => $this->ws, 'nature' => 'expense'])->sum('signed_minor'));
        $this->submit('investments', ['date' => '2024-02-02', 'action' => 'price', 'price' => '12.002'] + $trade)->assertNoContent();
        $this->assertNull($holding()->market);
        $this->assertSame('3000', $holding('2024-02-02')->market);
        $this->get('/investments')->assertOk();
        app(Post::class)->execute($this->owner, ['kind' => 'reversal', 'key' => (string) Str::uuid(), 'reversal_of' => DB::table('investment_trades')->where(['instrument_id' => $id, 'kind' => 'sell'])->value('entry_id')]);
        $this->assertSame('3600', $holding()->basis);
        $this->loginOwner('other');
        $this->submit('investments', $trade + ['action' => 'price', 'price' => '3'])->assertNotFound();
    }
}
