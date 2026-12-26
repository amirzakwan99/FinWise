<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Ledger\Money;
use App\Domain\Ledger\Post;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

final class CommitmentsController extends ModuleController
{
    private function expenses(string $ws): Builder
    {
        return DB::table('transactions as t')->join('journal_entries as j', 'j.id', '=', 't.entry_id')
            ->where('j.workspace_id', $ws)->where('j.status', 'posted')->where('t.kind', 'expense')
            ->whereNotExists(fn ($q) => $q->from('journal_entries as r')->whereColumn('r.reversal_of', 'j.id')->where('r.workspace_id', $ws)->where('r.status', 'posted'))
            ->selectRaw("j.id,j.currency,j.effective_date,t.note,(SELECT sum(signed_minor) FROM postings WHERE entry_id=j.id AND workspace_id=j.workspace_id AND nature='expense')-coalesce((SELECT sum(amount_minor) FROM commitment_payments WHERE entry_id=j.id AND workspace_id=j.workspace_id),0) AS unused");
    }

    public function index(Request $request): \Inertia\Response
    {
        $ws = $request->attributes->get('personalWorkspace')->id;
        $context = $this->context($request);
        $query = DB::table('commitment_status')->where('workspace_id', $ws);
        $summary = (clone $query)->whereNull('canceled_at')->groupBy('currency')->selectRaw('currency,sum(remaining)::text outstanding,sum(amount_minor)::text planned')->get();
        $items = $query->selectRaw("id,name,kind,currency,due_date,amount_minor::text,paid::text,remaining::text,case when canceled_at is not null then 'canceled' when remaining=0 then 'paid' when due_date<? then 'overdue' else 'upcoming' end as status", [$context['today']])->orderByRaw('(remaining=0 OR canceled_at IS NOT NULL),due_date,id')->simplePaginate(20);
        $expenses = $this->expenses($ws);
        if (Route::has('recurring')) {
            $expenses->selectRaw('exists(select 1 from recurring_occurrences o where o.workspace_id=j.workspace_id and o.entry_id=j.id) as recurring');
        }
        $entries = DB::query()->fromSub($expenses, 'e')->where('unused', '>', 0)->orderByDesc('effective_date')->limit(100)->get();

        return Inertia::render('commitments', $context + compact('summary', 'items', 'entries') + [
            'accounts' => DB::table('accounts')->where('workspace_id', $ws)->whereNull('archived_at')->get(['id', 'name', 'currency']),
            'categories' => DB::table('categories')->where('workspace_id', $ws)->whereNull('archived_at')->get(['id', 'name'])]);
    }

    public function store(Request $request): Response
    {
        $action = $request->validate(['action' => 'required|in:create,pay,cancel'])['action'];
        $rules = $action === 'create' ? ['name' => 'required|string|max:80', 'kind' => 'required|in:rent,utility,subscription,insurance,installment', 'currency' => 'required|string|exists:currencies,code', 'due_date' => 'required|date_format:Y-m-d'] : ['id' => 'required|uuid'];
        if ($action !== 'cancel') {
            $rules['amount'] = 'required|string|max:24';
        }
        if ($action === 'pay') {
            $rules += ['entry_id' => 'nullable|uuid', 'account_id' => 'required_without:entry_id|nullable|uuid', 'category_id' => 'required_without:entry_id|nullable|uuid', 'date' => 'required_without:entry_id|nullable|date_format:Y-m-d'];
        }
        $d = $request->validate($rules);

        return $this->mutate($request, 'commitment.'.$action, function (User $user, string $ws, string $key) use ($d, $action) {
            if ($action === 'create') {
                $digits = DB::table('currencies')->where('code', $d['currency'])->value('exponent');
                $amount = Money::minor($d['amount'], $digits);
                unset($d['amount']);
                abort_if(DB::table('commitments')->where('id', $key)->exists(), 409);
                DB::table('commitments')->insert($d + ['workspace_id' => $ws, 'id' => $key, 'amount_minor' => $amount]);

                return $key;
            }
            $bill = DB::table('commitment_status')->where(['id' => $d['id'], 'workspace_id' => $ws])->firstOrFail();
            abort_if($bill->canceled_at || $bill->remaining === '0', 409);
            if ($action === 'cancel') {
                DB::table('commitments')->where(['id' => $bill->id, 'workspace_id' => $ws])->update(['canceled_at' => now()]);

                return $bill->id;
            }
            $minor = Money::minor($d['amount'], DB::table('currencies')->where('code', $bill->currency)->value('exponent'));
            $links = DB::table('commitment_payments');
            abort_if($minor > (int) $bill->remaining || $links->where('id', $key)->exists(), 409);
            $entry = $d['entry_id'] ?? app(Post::class)->execute($user, ['key' => $key, 'kind' => 'expense', 'account_id' => $d['account_id'], 'currency' => $bill->currency, 'effective_date' => $d['date'], 'amount' => $d['amount'], 'note' => $bill->name, 'splits' => [['category_id' => $d['category_id'], 'amount' => $d['amount']]]]);
            $expense = $this->expenses($ws)->where('j.id', $entry)->firstOrFail();
            abort_if($expense->currency !== $bill->currency || $minor > (int) $expense->unused || DB::table('commitment_payments')->where(['workspace_id' => $ws, 'entry_id' => $entry, 'commitment_id' => $bill->id])->exists(), 409);
            DB::table('commitment_payments')->insert(['id' => $key, 'workspace_id' => $ws, 'entry_id' => $entry, 'commitment_id' => $bill->id, 'amount_minor' => $minor]);

            return $key;
        });
    }
}
