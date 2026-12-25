<?php

namespace Tests\Feature;

use App\Domain\Identity\CreateUser;
use App\Domain\Ledger\Reports;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class LedgerTest extends TestCase
{
    use DatabaseTransactions;

    private string $ws;

    private array $ids = [];

    private string $food;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $user = app(CreateUser::class)->provision(['name' => 'Demo', 'email' => 'ledger@example.test', 'password' => 'example word sequence', 'password_confirmation' => 'example word sequence'], true);
        $this->actingAs($user);
        $this->ws = $user->personalWorkspace()->id;
        foreach (['Bank' => 'asset', 'Saved' => 'cash', 'Card' => 'liability', 'Yen' => 'wallet'] as $name => $kind) {
            $this->ids[$name] = $this->postJson('/accounts', compact('name', 'kind') + ['currency' => $name === 'Yen' ? 'JPY' : 'MYR'])->assertOk()->json('id');
        }
        $this->food = DB::table('categories')->where('workspace_id', $this->ws)->value('id');
    }

    private function data(string $kind, string $value, string $name = 'Bank', ?string $to = null): array
    {
        $d = ['kind' => $kind, 'amount' => $value, 'effective_date' => '2024-02-29', 'currency' => 'MYR', 'account_id' => $this->ids[$name]];
        if ($to) {
            $d['to_id'] = $this->ids[$to];
        }
        if (in_array($kind, ['expense', 'income', 'refund'])) {
            $d['splits'] = [['category_id' => $this->food, 'amount' => $value]];
        }

        return $d;
    }

    private function sendEntry(array $data, ?string $key = null)
    {
        return $this->postJson('/transactions', $data, ['Idempotency-Key' => $key ?? (string) Str::uuid()]);
    }

    private function balance(string $name, string $value): void
    {
        $this->assertSame($value, Reports::balances(DB::table('accounts')->where('id', $this->ids[$name]), $this->ws)->first()->balance);
    }

    public function test_examples_retry_reversal_and_immutable_mapping(): void
    {
        $key = (string) Str::uuid();
        $data = $this->data('opening', '1000');
        $id = $this->sendEntry($data, $key)->assertOk()->json('id');
        $this->sendEntry(array_reverse($data, true), $key)->assertJsonPath('id', $id);
        $this->sendEntry($this->data('opening', '1'), $key)->assertConflict();
        $this->putJson('/accounts/'.$this->ids['Bank'], ['name' => 'Bank', 'currency' => 'JPY', 'kind' => 'asset'])->assertConflict();
        $this->sendEntry($this->data('transfer', '500', 'Bank', 'Saved'))->assertOk();
        $this->assertFalse(DB::table('postings')->whereIn('nature', ['income', 'expense'])->where('workspace_id', $this->ws)->exists());
        $this->sendEntry($this->data('income', '5200'))->assertOk();
        $this->sendEntry($this->data('expense', '100', 'Card'))->assertOk();
        $this->balance('Card', '10000');
        $this->sendEntry($this->data('transfer', '100', 'Bank', 'Card'))->assertOk();
        $this->balance('Card', '0');
        $this->sendEntry($this->data('refund', '20'))->assertOk();
        $expense = $this->sendEntry($this->data('expense', '80'))->assertOk()->json('id');
        $this->balance('Bank', '554000');
        $reverse = ['kind' => 'reversal', 'reversal_of' => $expense];
        $this->sendEntry($reverse)->assertOk();
        $this->sendEntry($reverse)->assertConflict();
        $this->balance('Bank', '562000');
        $this->sendEntry($this->data('expense', '81') + ['replacement_of' => $expense])->assertOk();
        $this->balance('Bank', '553900');
        $this->get('/transactions/'.$expense)->assertOk();
        $this->assertSame(0, DB::table('journal_lines')->where('workspace_id', $this->ws)->groupBy('entry_id', 'currency')->havingRaw('sum(signed_minor)<>0')->get(['entry_id'])->count());
        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');
    }

    public function test_validation_split_precision_and_rollback(): void
    {
        foreach (['0', '-1', '1.001', '10000000000000000', '1e2', 1.5] as $bad) {
            $this->sendEntry(['amount' => $bad] + $this->data('expense', '1'))->assertUnprocessable();
        }
        $this->sendEntry($this->data('transfer', '2', 'Bank', 'Yen'))->assertUnprocessable();
        $this->sendEntry(['tags' => [(string) Str::uuid()]] + $this->data('expense', '1'))->assertUnprocessable();
        $this->assertDatabaseMissing('journal_entries', ['workspace_id' => $this->ws]);
        $d = $this->data('expense', '2');
        $d['splits'][0]['amount'] = '1.00';
        $this->sendEntry($d)->assertUnprocessable();
        $d['splits'][] = $d['splits'][0];
        $this->sendEntry($d)->assertOk();
        $this->balance('Bank', '-200');
        $this->sendEntry(['currency' => 'JPY'] + $this->data('opening', '1.1', 'Yen'))->assertUnprocessable();
        $this->sendEntry(['currency' => 'JPY'] + $this->data('opening', '100', 'Yen'))->assertOk();
        $this->sendEntry($this->data('expense', '1') + ['file' => UploadedFile::fake()->create('a.exe', 1)])->assertUnprocessable();
    }

    public function test_dashboard_local_period_separate_totals_and_bounded_queries(): void
    {
        $this->travelTo(Carbon::parse('2024-01-31 16:02:00 UTC'));
        $this->get('/dashboard')->assertOk()->assertInertia(fn ($p) => $p->component('dashboard')->where('from', '2024-02-01')->where('to', '2024-02-29')->has('summary', 0));
        $this->sendEntry($this->data('opening', '1000'))->assertOk();
        $this->sendEntry($this->data('transfer', '500', 'Bank', 'Saved'))->assertOk();
        $this->sendEntry($this->data('income', '5200'))->assertOk();
        $this->sendEntry($this->data('expense', '80', 'Card'))->assertOk();
        $this->sendEntry($this->data('transfer', '80', 'Bank', 'Card'))->assertOk();
        $this->sendEntry($this->data('refund', '20'))->assertOk();
        $this->sendEntry(['currency' => 'JPY'] + $this->data('expense', '400', 'Yen'))->assertOk();
        $this->sendEntry(['effective_date' => '2024-03-01'] + $this->data('income', '123'))->assertOk();
        DB::enableQueryLog();
        $this->get('/dashboard')->assertOk()->assertInertia(fn ($p) => $p->where('summary.MYR.total.income', '520000')->where('summary.MYR.total.expense', '6000')->where('summary.MYR.total.net', '514000')->where('summary.MYR.total.rate', '98.8')->where('summary.MYR.categories.0.expense', '6000')->where('summary.JPY.total.rate', null)->where('summary.JPY.total.expense', '400')->has('recent', 6));
        $this->assertLessThan(20, count(DB::getQueryLog()));
        DB::disableQueryLog();
        $this->get('/dashboard?from=2024-02-01&to=2024-03-01')->assertInertia(fn ($p) => $p->has('summary.MYR.months', 2)->where('summary.MYR.total.income', '532300'));
        $this->getJson('/dashboard?from=2024-03-01&to=2024-02-01')->assertUnprocessable();
    }

    public function test_private_receipt_and_foreign_record_scope(): void
    {
        $file = UploadedFile::fake()->createWithContent('receipt.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
        $id = $this->sendEntry($this->data('expense', '2') + ['file' => $file])->assertOk()->json('id');
        $path = '/receipts/'.DB::table('attachments')->where('entry_id', $id)->value('id');
        $this->get($path)->assertOk()->assertDownload('receipt.png');
        $other = app(CreateUser::class)->provision(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'example word sequence', 'password_confirmation' => 'example word sequence'], true);
        $this->actingAs($other);
        $this->get($path)->assertNotFound();
        $this->get('/transactions/'.$id)->assertNotFound();
        $this->sendEntry($this->data('expense', '2'))->assertUnprocessable();
        $this->sendEntry(['kind' => 'reversal', 'reversal_of' => $id])->assertNotFound();
    }

    public function test_direct_sql_rejects_unbalanced_and_late_changes(): void
    {
        $id = $this->sendEntry($this->data('opening', '1'))->assertOk()->json('id');
        $line = (array) DB::table('journal_lines')->where('entry_id', $id)->first();
        unset($line['id']);
        foreach (['empty', 'unbalanced', 'insert', 'update', 'delete', 'entry'] as $operation) {
            try {
                DB::transaction(function () use ($operation, $id, $line) {
                    if (in_array($operation, ['empty', 'unbalanced'])) {
                        $new = (string) Str::uuid();
                        DB::table('journal_entries')->insert(['workspace_id' => $this->ws, 'id' => $new, 'currency' => 'MYR', 'effective_date' => '2024-02-29', 'idempotency_key' => (string) Str::uuid(), 'payload_hash' => str_repeat('0', 64)]);
                        if ($operation === 'unbalanced') {
                            DB::table('journal_lines')->insert(['entry_id' => $new] + $line);
                        }
                        DB::table('journal_entries')->where('id', $new)->update(['status' => 'posted']);
                        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');
                    } elseif ($operation === 'insert') {
                        DB::table('journal_lines')->insert($line);
                    } elseif ($operation === 'update') {
                        DB::table('journal_lines')->where('entry_id', $id)->update(['signed_minor' => 5]);
                    } elseif ($operation === 'entry') {
                        DB::table('journal_entries')->where('id', $id)->delete();
                    } else {
                        DB::table('journal_lines')->where('entry_id', $id)->delete();
                    }
                });
                $this->fail($operation);
            } catch (QueryException $exception) {
                $this->assertSame('P0001', $exception->getCode());
            }
        }
    }
}
