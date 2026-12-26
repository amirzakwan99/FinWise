<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Ledger\Money;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class SavingsController extends ModuleController
{
    public function index(Request $request): \Inertia\Response
    {
        $ws = $request->attributes->get('personalWorkspace')->id;
        $context = $this->context($request);
        $goals = DB::select(<<<'SQL'
WITH totals AS (
 SELECT g.*, greatest(target-allocated,0) AS remaining,
 sum(greatest(allocated,0)) FILTER(WHERE archived_at IS NULL) OVER(PARTITION BY account_id) AS reserved,
 greatest(1,(extract(year FROM deadline)-extract(year FROM ?::date))*12+extract(month FROM deadline)-extract(month FROM ?::date)+1) months
 FROM goal_progress g WHERE workspace_id=?
), balances AS (
 SELECT account_id,sum(signed_minor) balance FROM postings WHERE workspace_id=? GROUP BY account_id
)
SELECT g.id,g.name,g.deadline,g.account_id,g.currency,g.target::text,g.allocated::text,g.remaining::text,
 div(g.remaining+months-1,months)::text AS monthly,g.archived_at,
 greatest(0,reserved-greatest(0,coalesce(b.balance,0)))::text AS gap
 FROM totals g LEFT JOIN balances b USING(account_id) ORDER BY archived_at NULLS FIRST,deadline,id
SQL, [$context['today'], $context['today'], $ws, $ws]);
        $accounts = DB::table('accounts')->where(['workspace_id' => $ws, 'nature' => 'asset'])->whereNull('archived_at')->get(['id', 'name', 'currency']);
        $history = DB::table('goal_contributions as c')->join('savings_goals as g', 'c.goal_id', '=', 'g.id')->where('c.workspace_id', $ws)
            ->selectRaw("g.name,g.currency,c.entry_id,c.amount::text,c.created_at,exists(select 1 from journal_entries r where r.workspace_id=c.workspace_id and r.reversal_of=c.entry_id and r.status='posted') reversed")->orderByDesc('c.created_at')->orderBy('c.id')->simplePaginate(20);
        $transfers = DB::table('postings as p')->join('transactions as t', 'p.entry_id', '=', 't.entry_id')->where(['p.workspace_id' => $ws, 't.kind' => 'transfer', 'p.nature' => 'asset'])->where('p.signed_minor', '>', 0)
            ->whereNotExists(fn ($q) => $q->from('journal_entries as r')->whereColumn('r.reversal_of', 'p.entry_id')->where('r.status', 'posted'))
            ->whereNotExists(fn ($q) => $q->from('goal_contributions as c')->whereColumn('c.entry_id', 'p.entry_id'))
            ->orderByDesc('p.effective_date')->limit(100)->selectRaw('p.account_id,p.entry_id,p.effective_date,p.signed_minor::text as amount')->get();

        return Inertia::render('savings', $context + compact('goals', 'accounts', 'history', 'transfers'));
    }

    public function store(Request $request): Response
    {
        $action = $request->validate(['action' => 'required|in:create,allocate,withdraw,link,archive'])['action'];
        $rules = match ($action) {
            'create' => ['name' => 'required|string|max:80', 'account_id' => 'required|uuid', 'deadline' => 'required|date_format:Y-m-d|after:0001-01-01', 'amount' => 'required|string|max:24', 'currency' => 'required|string'],
            'link' => ['id' => 'required|uuid', 'entry_id' => 'required|uuid'],
            'archive' => ['id' => 'required|uuid'],
            default => ['id' => 'required|uuid', 'amount' => 'required|string|max:24']
        };
        $d = $request->validate($rules);

        return $this->mutate($request, 'goal.'.$action, function (User $user, string $ws, string $key) use ($d, $action) {
            if ($action === 'create') {
                $a = DB::table('accounts')->where(['workspace_id' => $ws, 'id' => $d['account_id'], 'nature' => 'asset'])->whereNull('archived_at')->firstOrFail();
                abort_if($a->currency !== $d['currency'], 422);
                $target = Money::minor($d['amount'], DB::table('currencies')->where('code', $a->currency)->value('exponent'));
                unset($d['amount']);
                abort_if(DB::table('savings_goals')->where('id', $key)->exists(), 409);
                DB::table('savings_goals')->insert($d + ['id' => $key, 'workspace_id' => $ws, 'target' => $target]);

                return $key;
            }
            $g = DB::table('goal_progress')->where(['workspace_id' => $ws, 'id' => $d['id']])->whereNull('archived_at')->firstOrFail();
            if ($action === 'archive') {
                abort_if((int) $g->allocated < $g->target, 409);
                DB::table('savings_goals')->where(['id' => $g->id, 'workspace_id' => $ws])->update(['archived_at' => now()]);

                return $g->id;
            }
            abort_if(DB::table('goal_contributions')->where('id', $key)->exists(), 409);
            if ($action === 'link') {
                $entry = $d['entry_id'];
                abort_if(DB::table('goal_contributions')->where(['workspace_id' => $ws, 'entry_id' => $entry])->exists() || DB::table('journal_entries')->where(['workspace_id' => $ws, 'reversal_of' => $entry, 'status' => 'posted'])->exists(), 409);
                $amount = DB::table('postings as p')->join('transactions as t', 't.entry_id', '=', 'p.entry_id')->where(['p.workspace_id' => $ws, 'p.account_id' => $g->account_id, 'p.currency' => $g->currency, 'p.entry_id' => $entry, 't.kind' => 'transfer'])->where('p.signed_minor', '>', 0)->firstOrFail()->signed_minor;
            } else {
                $amount = Money::minor($d['amount'], DB::table('currencies')->where('code', $g->currency)->value('exponent'));
                if ($action === 'withdraw') {
                    abort_if($amount > (int) $g->allocated, 409);
                    $amount = -$amount;
                }
            }
            DB::table('goal_contributions')->insert(['workspace_id' => $ws, 'id' => $key, 'goal_id' => $g->id, 'entry_id' => $entry ?? null, 'amount' => $amount]);

            return $key;
        });
    }
}
