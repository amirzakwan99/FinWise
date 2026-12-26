<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Ledger\Money;
use App\Domain\Ledger\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class InvestmentsController extends ModuleController
{
    public function index(Request $request): \Inertia\Response
    {
        $ws = $request->attributes->get('personalWorkspace')->id;
        $context = $this->context($request);
        $request->validate(['instrument' => 'sometimes|uuid']);
        $accounts = DB::table('accounts')->where(['workspace_id' => $ws, 'nature' => 'asset'])->whereNull('archived_at')->get(['id', 'name', 'currency']);
        $categories = DB::table('categories')->where('workspace_id', $ws)->whereNull('archived_at')->get(['id', 'name']);
        $items = DB::table('instruments as i')->join('accounts as a', 'a.id', '=', 'i.account_id')->where('i.workspace_id', $ws)->orderBy('a.name')->get(['i.id', 'i.kind', 'i.currency', 'i.account_id', 'a.name']);
        $id = $request->query('instrument') ?? $items->first()?->id;
        $day = $context['today'];
        $position = $items->contains('id', $id) ? DB::selectOne('select *,market-basis+realized+distributions-fees as gain,priced<?::date-30 as stale from holding(?,?,?)', [$day, $ws, $id, $day]) : null;
        $prices = DB::table('investment_prices')->where(['workspace_id' => $ws, 'instrument_id' => $id])->orderByDesc('as_of')->simplePaginate(20)->appends(['instrument' => $id]);

        return Inertia::render('investments', $context + compact('accounts', 'categories', 'items', 'id', 'position', 'prices'));
    }

    public function store(Request $request, Post $post): Response
    {
        $action = $request->validate(['action' => 'required|in:create,price,buy,sell,contribution,dividend,fee'])['action'];
        $amount = ['required', 'string', 'max:24'];
        $base = ['id' => 'required|uuid', 'date' => 'required|date_format:Y-m-d|before_or_equal:'.$this->context($request)['today']];
        $account = ['account_id' => 'required|uuid'];
        $d = $request->validate(match ($action) {
            'create' => $account + ['kind' => 'required|in:epf,asnb,th,gold,shares'],
            'price' => $base + ['price' => $amount],
            'dividend','fee' => $base + $account + ['amount' => $amount, 'category_id' => 'required|uuid'],
            default => $base + $account + ['quantity' => $amount, 'price' => $amount]
        });

        return $this->mutate($request, 'investment.'.$action, function (User $user, string $ws, string $key) use ($post, $d, $action) {
            $row = ['id' => $key, 'workspace_id' => $ws];
            if ($action === 'create') {
                $a = DB::table('accounts')->where(['workspace_id' => $ws, 'id' => $d['account_id'], 'nature' => 'asset'])->whereNull('archived_at')->firstOrFail();
                abort_if(DB::table('postings')->where(['workspace_id' => $ws, 'account_id' => $a->id])->exists() || ! DB::table('instruments')->insertOrIgnore($row + ['account_id' => $a->id, 'kind' => $d['kind'], 'currency' => $a->currency]), 409);

                return $key;
            }
            $i = DB::table('instruments')->where(['workspace_id' => $ws, 'id' => $d['id']])->firstOrFail();
            $row['instrument_id'] = $i->id;
            if (isset($d['price'])) {
                Money::minor($d['price'], 8);
            }
            if ($action === 'price') {
                DB::table('investment_prices')->upsert([$row + ['as_of' => $d['date'], 'price' => $d['price']]], ['workspace_id', 'instrument_id', 'as_of'], ['price']);

                return $i->id;
            }
            $cash = $d['account_id'];
            DB::table('accounts')->where(['workspace_id' => $ws, 'id' => $cash, 'nature' => 'asset', 'currency' => $i->currency])->whereNull('archived_at')->firstOrFail();
            abort_if(DB::table('instruments')->where(['workspace_id' => $ws, 'account_id' => $cash])->exists() || DB::table('investment_trades')->where('id', $key)->exists(), 409);
            $digits = DB::table('currencies')->where('code', $i->currency)->value('exponent');
            $entry = ['key' => $key, 'currency' => $i->currency, 'effective_date' => $d['date']];
            if (isset($d['quantity'])) {
                Money::minor($d['quantity'], 8);
                $value = DB::selectOne('select portfolio_round(?::numeric*?::numeric*power(10::numeric,?::numeric),1)::text as minor', [$d['quantity'], $d['price'], $digits])->minor;
                abort_if(strlen($value) > 18 || $value === '0', 422);
                $amount = (int) $value;
                $entry += ['kind' => 'transfer', 'account_id' => $action === 'sell' ? $i->account_id : $cash, 'to_id' => $action === 'sell' ? $cash : $i->account_id, 'amount' => Money::decimal($amount, $digits)];
            } else {
                $amount = Money::minor($d['amount'], $digits);
                $entry += ['kind' => $action === 'fee' ? 'expense' : 'income', 'account_id' => $cash, 'amount' => $d['amount'], 'splits' => [['amount' => $d['amount'], 'category_id' => $d['category_id']]]];
            }
            $journal = $post->execute($user, $entry);
            DB::table('investment_trades')->insert($row + ['kind' => $action, 'entry_id' => $journal, 'quantity' => $d['quantity'] ?? 0, 'price' => $d['price'] ?? null, 'amount' => $amount]);
            abort_unless((bool) DB::selectOne("select valid from holding(?,?,'infinity')", [$ws, $i->id])->valid, 409);

            return $key;
        });
    }
}
