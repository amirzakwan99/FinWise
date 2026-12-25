<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Catalog;
use App\Domain\Ledger\Reports;
use App\Http\Requests\CatalogRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class CatalogController
{
    public function index(CatalogRequest $request): Response
    {
        $ws = $request->attributes->get('personalWorkspace')->id;
        $table = $request->collection()->value;
        $q = $request->validated('q') ?? '';
        $query = DB::table($table)->where('workspace_id', $ws);
        if ($q !== '') {
            $query->where('name', 'ilike', '%'.$q.'%');
        }
        if ($table === 'accounts') {
            $query = Reports::balances($query, $ws)->orderBy('position');
        }

        return Inertia::render('catalog', [
            'lang' => DB::table('user_settings')->where('user_id', $request->user()->id)->value('locale'),
            'collection' => $table, 'q' => $q, 'rows' => $query->orderBy('name')->simplePaginate(16)->appends(['q' => $q]),
            'parents' => $table === 'categories' ? DB::table('categories')->where('workspace_id', $ws)->orderBy('name')->get(['id', 'name', 'archived_at']) : [],
            'currencies' => DB::table('currencies')->pluck('exponent', 'code'),
        ]);
    }

    public function write(CatalogRequest $request, Catalog $catalog): JsonResponse
    {
        $id = $catalog->save($request->user(), $request->attributes->get('personalWorkspace')->id, $request->collection(), $request->route('id'), $request->validated(), $request->isMethod('DELETE'));

        return response()->json(['id' => $id]);
    }
}
