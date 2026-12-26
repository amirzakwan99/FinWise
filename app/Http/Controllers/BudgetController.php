<?php

namespace App\Http\Controllers;

use App\Domain\Budgets\Limits;
use App\Http\Requests\BudgetRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class BudgetController
{
    public function index(BudgetRequest $request): Response
    {
        $workspace = $request->attributes->get('personalWorkspace')->id;
        $settings = DB::table('user_settings')->where('user_id', $request->user()->id)->firstOrFail();
        $month = $request->validated('month') ?? now($settings->timezone)->format('Y-m');
        $currency = $request->validated('currency') ?? 'MYR';
        $rows = DB::table('budget_status as b')->join('categories as c', function ($join) {
            $join->on('c.workspace_id', '=', 'b.workspace_id')->on('c.id', '=', 'b.category_id');
        })->where(['b.workspace_id' => $workspace, 'period' => $month.'-01', 'currency' => $currency])->orderBy('c.name')
            ->selectRaw('b.id,b.category_id,c.name,c.archived_at,b.revision,b.snapshot_at,b.warning,
 b.limit_minor::text,b.carry_minor::text,b.available_minor::text,b.used_minor::text,b.remaining_minor::text')->get();

        return Inertia::render('budgets', compact('month', 'currency', 'rows') + ['lang' => $settings->locale,
            'currencies' => DB::table('currencies')->pluck('exponent', 'code'),
            'categories' => DB::table('categories')->where('workspace_id', $workspace)->whereNull('archived_at')->orderBy('name')->get(['id', 'name'])]);
    }

    public function store(BudgetRequest $request, Limits $limits): JsonResponse
    {
        $id = $limits->save($request->user(), $request->attributes->get('personalWorkspace')->id, $request->validated());

        return response()->json(['id' => $id]);
    }
}
