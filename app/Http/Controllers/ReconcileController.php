<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Ledger\Money;
use App\Domain\Ledger\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

final class ReconcileController extends ModuleController
{
    public function index(Request $request): \Inertia\Response
    {
        $ws = $request->attributes->get('personalWorkspace')->id;
        $request->validate(['session' => 'sometimes|uuid', 'page' => 'sometimes|integer|min:1|max:100000']);
        $q = DB::table('reconciliation_status')->where('workspace_id', $ws)->selectRaw('id,name,account_id,currency,start_date,end_date,opening::text,closing::text,discrepancy,review,superseded,closed_at,nature');
        $history = (clone $q)->orderByDesc('created_at')->orderBy('id')->get();
        $s = $request->has('session') ? $q->where('id', $request->query('session'))->firstOrFail() : $history->first();
        $items = null;
        if ($s) {
            $lines = DB::table('postings as p')->join('transactions as t', 'p.entry_id', '=', 't.entry_id')
                ->where(['p.workspace_id' => $ws, 'p.account_id' => $s->account_id])->whereBetween('p.effective_date', [$s->start_date, $s->end_date])
                ->selectRaw('p.entry_id,p.effective_date,t.note,(p.signed_minor*?)::text amount,exists(select 1 from reconciliation_lines l where l.workspace_id=p.workspace_id and l.session_id=? and l.entry_id=p.entry_id) cleared', [$s->nature === 'liability' ? -1 : 1, $s->id]);
            if (Route::has('imports')) {
                $lines->selectRaw('exists(select 1 from import_rows i where i.workspace_id=p.workspace_id and i.entry_id=p.entry_id) imported');
            }
            $items = $lines->orderBy('p.effective_date')->orderBy('p.entry_id')->simplePaginate(30)->appends(['session' => $s->id]);
        }

        return Inertia::render('reconcile', $this->context($request) + compact('history', 'items', 's') + ['accounts' => DB::table('accounts')->where('workspace_id', $ws)->get(['name', 'id', 'currency']), 'categories' => DB::table('categories')->where('workspace_id', $ws)->whereNull('archived_at')->get(['id', 'name'])]);
    }

    private function signed(string $value, int $digits): int
    {
        if (preg_match('/^0(?:\.0{1,3})?$/D', $value) && strlen(explode('.', $value)[1] ?? '') <= $digits) {
            return 0;
        }

        return str_starts_with($value, '-') ? -Money::minor(substr($value, 1), $digits) : Money::minor($value, $digits);
    }

    public function store(Request $request): Response
    {
        $action = $request->validate(['action' => 'required|in:create,clear,unclear,adjust,finalize,reopen'])['action'];
        $d = $request->validate($action === 'create' ? ['start_date' => 'required|date_format:Y-m-d', 'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date', 'opening' => 'required|string|max:24', 'closing' => 'required|string|max:24', 'account_id' => 'required|uuid'] : ['id' => 'required|uuid', 'entry_id' => 'required_if:action,clear,unclear|uuid', 'category_id' => 'required_if:action,adjust|uuid', 'approved' => 'required_if:action,adjust|string']);

        return $this->mutate($request, 'statement.'.$action, function (User $user, string $ws, string $key) use ($action, $d) {
            if ($action === 'create') {
                $a = DB::table('accounts')->where(['workspace_id' => $ws, 'id' => $d['account_id']])->firstOrFail();
                $digits = DB::table('currencies')->where('code', $a->currency)->value('exponent');
                abort_if(DB::table('reconciliations')->where(['workspace_id' => $ws, 'account_id' => $a->id])->where('start_date', '<=', $d['end_date'])->where('end_date', '>=', $d['start_date'])->exists(), 409);
                foreach (['opening', 'closing'] as $field) {
                    $d[$field] = $this->signed($d[$field], $digits);
                }
                DB::table('reconciliations')->insert($d + ['id' => $key, 'workspace_id' => $ws, 'currency' => $a->currency, 'nature' => $a->nature]);

                return $key;
            }
            $s = DB::table('reconciliation_status')->where(['workspace_id' => $ws, 'id' => $d['id']])->firstOrFail();
            $base = ['workspace_id' => $ws, 'session_id' => $s->id];
            if ($action === 'reopen') {
                abort_unless($s->closed_at && ! $s->superseded, 409);
                DB::insert('INSERT INTO reconciliations(id,workspace_id,account_id,currency,nature,start_date,end_date,opening,closing,reopened_from) SELECT ?,workspace_id,account_id,currency,nature,start_date,end_date,opening,closing,id FROM reconciliations WHERE workspace_id=? AND id=?', [$key, $ws, $s->id]);
                DB::insert('INSERT INTO reconciliation_lines SELECT workspace_id,?,entry_id FROM reconciliation_lines WHERE workspace_id=? AND session_id=?', [$key, $ws, $s->id]);

                return $key;
            }
            abort_if($s->closed_at !== null, 409);
            if ($action === 'finalize') {
                abort_if($s->discrepancy !== '0' || $s->review, 409);
                DB::table('reconciliation_closures')->insert($base + ['actor' => $user->id]);
            } elseif ($action === 'adjust') {
                abort_if($s->review || $d['approved'] !== $s->discrepancy || $s->discrepancy === '0' || strlen(ltrim($s->discrepancy, '-')) > 18, 409);
                $minor = (int) $s->discrepancy * ($s->nature === 'liability' ? -1 : 1);
                $amount = Money::decimal((int) abs($minor), DB::table('currencies')->where('code', $s->currency)->value('exponent'));
                $entry = app(Post::class)->execute($user, ['kind' => $minor > 0 ? 'income' : 'expense', 'key' => $key, 'account_id' => $s->account_id, 'currency' => $s->currency, 'amount' => $amount, 'effective_date' => $s->end_date, 'splits' => [['category_id' => $d['category_id'], 'amount' => $amount]]]);
                DB::table('reconciliation_lines')->insert($base + ['entry_id' => $entry]);
            } else {
                DB::table('postings')->where(['workspace_id' => $ws, 'account_id' => $s->account_id, 'entry_id' => $d['entry_id']])->whereBetween('effective_date', [$s->start_date, $s->end_date])->firstOrFail();
                $line = $base + ['entry_id' => $d['entry_id']];
                if ($action === 'clear') {
                    DB::table('reconciliation_lines')->insertOrIgnore($line);
                } else {
                    DB::table('reconciliation_lines')->where($line)->delete();
                }
            }

            return $s->id;
        });
    }
}
