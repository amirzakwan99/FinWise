<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Debts\Amortization;
use App\Domain\Ledger\Money;
use App\Domain\Ledger\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

final class DebtsController extends ModuleController
{
    public function index(Request $request): \Inertia\Response
    {
        $ws = $request->attributes->get('personalWorkspace')->id;
        $request->validate(['loan' => 'sometimes|uuid']);
        $accounts = DB::table('accounts')->where('workspace_id', $ws)->whereNull('archived_at')->get(['id', 'name', 'currency', 'nature']);
        $loans = DB::table('loans as l')->join('accounts as a', 'a.id', '=', 'l.account_id')->where('l.workspace_id', $ws)->selectRaw('l.id,a.name,l.currency,l.rate,l.principal::text,l.months,l.account_id,coalesce((select -sum(signed_minor) from postings p where p.account_id=l.account_id and p.workspace_id=l.workspace_id),0)::text outstanding')->orderByDesc('l.created_at')->get();
        $id = $request->query('loan') ?? $loans->first()?->id;
        $scope = ['workspace_id' => $ws, 'loan_id' => $id];
        $plan = DB::table('loan_installments')->where($scope)->orderBy('number')->selectRaw('id,number,due_date,amount::text,interest::text,manual')->get();
        $payments = DB::table('loan_payments as p')->join('journal_entries as j', 'p.entry_id', '=', 'j.id')->where(['p.workspace_id' => $ws, 'loan_id' => $id])->orderByDesc('p.created_at')->selectRaw("entry_id,j.effective_date,p.principal::text,p.interest::text,p.fee::text,exists(select 1 from journal_entries r where r.workspace_id=p.workspace_id and r.reversal_of=p.entry_id and r.status='posted') reversed")->simplePaginate(20)->appends(['loan' => $id]);
        $categories = DB::table('categories')->where('workspace_id', $ws)->whereNull('archived_at')->get(['id', 'name']);
        $bills = Route::has('commitments') ? DB::table('commitment_status')->where('workspace_id', $ws)->whereNull('canceled_at')->where('remaining', '>', 0)->get(['id', 'name', 'currency']) : [];

        return Inertia::render('debts', $this->context($request) + compact('accounts', 'loans', 'id', 'plan', 'payments', 'categories', 'bills'));
    }

    public function store(Request $request, Post $post, Amortization $schedule): Response
    {
        $action = $request->validate(['action' => 'required|in:create,pay,override'])['action'];
        $d = $request->validate(match ($action) {
            'create' => ['account_id' => 'required|uuid', 'amount' => 'required|string|max:24', 'months' => 'required|integer|between:1,480', 'rate' => 'required|integer|between:0,10000', 'date' => 'required|date_format:Y-m-d', 'due' => 'required|date_format:Y-m-d|after_or_equal:date|before:9950-01-01'],
            'override' => ['id' => 'required|uuid', 'installment' => 'required|uuid', 'date' => 'required|date_format:Y-m-d', 'amount' => 'required|string|max:24'],
            default => ['id' => 'required|uuid', 'account_id' => 'required|uuid', 'amount' => 'required|string|max:24', 'interest' => 'nullable|string|max:24', 'fee' => 'nullable|string|max:24', 'category_id' => 'required|uuid', 'date' => 'required|date_format:Y-m-d', 'bill' => 'nullable|uuid']
        });

        return $this->mutate($request, 'loan.'.$action, function (User $user, string $ws, string $key) use ($action, $d, $post, $schedule) {
            if ($action === 'create') {
                $a = DB::table('accounts')->where(['workspace_id' => $ws, 'id' => $d['account_id'], 'nature' => 'liability'])->whereNull('archived_at')->firstOrFail();
                abort_if(DB::table('postings')->where(['workspace_id' => $ws, 'account_id' => $a->id])->exists() || DB::table('loans')->where('id', $key)->exists(), 409);
                $principal = Money::minor($d['amount'], DB::table('currencies')->where('code', $a->currency)->value('exponent'));
                $post->execute($user, ['kind' => 'opening', 'account_id' => $a->id, 'amount' => $d['amount'], 'currency' => $a->currency, 'key' => $key, 'effective_date' => $d['date']]);
                DB::table('loans')->insert(['workspace_id' => $ws, 'id' => $key, 'account_id' => $a->id, 'currency' => $a->currency, 'principal' => $principal, 'rate' => $d['rate'], 'months' => $d['months'], 'first_due' => $d['due']]);
                $rows = $schedule->plan($principal, (int) $d['rate'], (int) $d['months'], $d['due']);
                DB::table('loan_installments')->insert(array_map(fn ($r) => $r + ['workspace_id' => $ws, 'loan_id' => $key], $rows));

                return $key;
            }
            $l = DB::table('loans')->where(['workspace_id' => $ws, 'id' => $d['id']])->firstOrFail();
            $digits = DB::table('currencies')->where('code', $l->currency)->value('exponent');
            $principal = Money::minor($d['amount'], $digits);
            if ($action === 'override') {
                abort_unless((bool) DB::table('loan_installments')->where(['workspace_id' => $ws, 'loan_id' => $l->id, 'id' => $d['installment']])->update(['amount' => $principal, 'due_date' => $d['date'], 'manual' => true]), 404);

                return $l->id;
            }
            DB::table('accounts')->where(['workspace_id' => $ws, 'id' => $d['account_id'], 'nature' => 'asset', 'currency' => $l->currency])->firstOrFail();
            $balance = DB::table('postings')->where(['workspace_id' => $ws, 'account_id' => $l->account_id])->sum('signed_minor');
            abort_if($principal > -(int) $balance || DB::table('loan_payments')->where('id', $key)->exists(), 409);
            $charges = [];
            $parts = [];
            foreach (['interest', 'fee'] as $field) {
                $value = $d[$field] ?? '0';
                $parts[$field] = preg_match('/^0(?:\.0{1,3})?$/D', $value) && strlen(explode('.', $value)[1] ?? '') <= $digits ? 0 : Money::minor($value, $digits);
                if ($parts[$field]) {
                    $charges[] = ['amount' => $value, 'category_id' => $d['category_id']];
                }
            }
            $entry = $post->execute($user, ['key' => $key, 'kind' => 'transfer', 'account_id' => $d['account_id'], 'to_id' => $l->account_id, 'amount' => $d['amount'], 'currency' => $l->currency, 'charges' => $charges, 'effective_date' => $d['date']]);
            DB::table('loan_payments')->insert($parts + ['workspace_id' => $ws, 'id' => $key, 'loan_id' => $l->id, 'entry_id' => $entry, 'principal' => $principal]);
            if (! empty($d['bill'])) {
                abort_unless(Route::has('commitments'), 404);
                $bill = DB::table('commitment_status')->where(['workspace_id' => $ws, 'id' => $d['bill'], 'currency' => $l->currency])->whereNull('canceled_at')->firstOrFail();
                $total = $principal + $parts['interest'] + $parts['fee'];
                abort_if($total > (int) $bill->remaining, 409);
                DB::table('commitment_payments')->insert(['workspace_id' => $ws, 'id' => $key, 'commitment_id' => $bill->id, 'entry_id' => $entry, 'amount_minor' => $total]);
            }

            return $key;
        });
    }
}
