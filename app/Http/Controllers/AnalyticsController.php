<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Analytics\Trends;
use App\Domain\Analytics\Valuations;
use App\Domain\Ledger\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class AnalyticsController extends ModuleController
{
    public function index(Request $request, Trends $trends): Response
    {
        $context = $this->context($request);
        $ws = $request->attributes->get('personalWorkspace')->id;
        $d = $request->validate(['year' => 'sometimes|integer|between:1004,9999', 'category' => 'nullable|uuid']);
        $year = (int) ($d['year'] ?? substr($context['today'], 0, 4));
        $category = $d['category'] ?? null;
        $categories = DB::table('categories')->where('workspace_id', $ws)->orderBy('name')->get(['id', 'name']);
        abort_if($category && ! $categories->contains('id', $category), 404);
        $rows = $trends->read($ws, $year, $category);
        $valuations = [];
        foreach (app()->tagged(Valuations::class) as $provider) {
            $valuations = array_merge($valuations, $provider->asOf($ws, $year.'-12-31'));
        }

        return Inertia::render('analytics', $context + compact('rows', 'categories', 'category', 'year', 'valuations'));
    }

    private function delta(string $value, int $digits): int
    {
        if ($value === '0') {
            return 0;
        }

        return str_starts_with($value, '-') ? -Money::minor(substr($value, 1), $digits) : Money::minor($value, $digits);
    }

    public function store(Request $request): JsonResponse
    {
        $d = $request->validate(['year' => 'required|integer|between:1004,9999', 'currency' => 'required|string|exists:currencies,code', 'income' => 'required|string|max:24', 'expense' => 'required|string|max:24']);
        $digits = DB::table('currencies')->where('code', $d['currency'])->value('exponent');
        $projection = DB::selectOne(<<<'SQL'
WITH adjusted AS (
SELECT coalesce(-sum(signed_minor) FILTER (WHERE nature='income'),0)+?::numeric i,
coalesce(sum(signed_minor) FILTER (WHERE nature='expense'),0)+?::numeric e
FROM postings WHERE workspace_id=? AND currency=? AND effective_date BETWEEN ? AND ?
)
SELECT i::text income,e::text expense,(i-e)::text net FROM adjusted
SQL, [$this->delta($d['income'], $digits), $this->delta($d['expense'], $digits), $request->attributes->get('personalWorkspace')->id, $d['currency'], $d['year'].'-01-01', $d['year'].'-12-31']);

        return response()->json(['currency' => $d['currency'], 'projection' => $projection]);
    }
}
