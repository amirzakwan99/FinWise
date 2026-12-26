<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Ledger\Money;
use App\Domain\Networth\Snapshots;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class NetworthController extends ModuleController
{
    public function index(Request $request): \Inertia\Response
    {
        $ws = $request->attributes->get('personalWorkspace')->id;
        $request->validate(['date' => 'sometimes|date_format:Y-m-d']);
        $rows = DB::table('worth_snapshots')->where('workspace_id', $ws)->orderByDesc('as_of');
        $history = (clone $rows)->selectRaw('as_of,target,total::text,covered,item_count,version')->limit(60)->get();
        $current = $rows->where('as_of', $request->query('date') ?? $history->first()?->as_of)->selectRaw('as_of,target,total::text,covered,item_count,version,items')->first();
        if ($current) {
            $current->items = json_decode($current->items, true, flags: JSON_THROW_ON_ERROR);
        }

        return Inertia::render('networth', $this->context($request) + compact('current', 'history'));
    }

    public function store(Request $request, Snapshots $snapshots): Response
    {
        $action = $request->validate(['action' => 'required|in:manual,rate,snapshot'])['action'];
        $code = 'required|string|exists:currencies,code';
        $d = $request->validate(['date' => 'required|date_format:Y-m-d|before_or_equal:'.$this->context($request)['today']] + match ($action) {
            'manual' => ['name' => 'required|string|max:80', 'currency' => $code, 'nature' => 'required|in:asset,liability', 'amount' => 'required|string|max:24', 'account_id' => 'prohibited'],
            'rate' => ['currency' => $code, 'target' => $code.'|different:currency', 'rate' => 'required|string|max:24'],
            default => ['target' => $code]
        });

        return $this->mutate($request, 'worth.'.$action, function (User $user, string $ws, string $key) use ($snapshots, $d, $action) {
            $row = ['workspace_id' => $ws, 'id' => $key, 'as_of' => $d['date']];
            if ($action === 'snapshot') {
                $snapshots->save($ws, $d['date'], $d['target']);
            } elseif ($action === 'rate') {
                Money::minor($d['rate'], 8);
                DB::table('worth_rates')->upsert([$row + ['currency' => $d['currency'], 'target' => $d['target'], 'rate' => $d['rate']]], ['workspace_id', 'currency', 'target', 'as_of'], ['rate']);
            } else {
                abort_if(DB::table('accounts')->where('workspace_id', $ws)->whereRaw('lower(name)=lower(?)', [$d['name']])->exists(), 409);
                $digits = DB::table('currencies')->where('code', $d['currency'])->value('exponent');
                $amount = $d['amount'] === '0' ? 0 : Money::minor($d['amount'], $digits);
                DB::table('manual_values')->upsert([$row + ['name' => $d['name'], 'currency' => $d['currency'], 'nature' => $d['nature'], 'amount' => $amount]], ['workspace_id', 'name', 'as_of'], ['currency', 'nature', 'amount']);
            }

            return $key;
        });
    }
}
