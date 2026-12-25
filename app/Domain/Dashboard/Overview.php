<?php

declare(strict_types=1);

namespace App\Domain\Dashboard;

use App\Domain\Ledger\Reports;
use Illuminate\Support\Facades\DB;

final class Overview
{
    /** @return array<string,mixed> */
    public function read(string $workspace, string $from, string $to): array
    {
        // A single aggregate over the period supplies both charts and totals.
        // div and mod implement half-even rounding to one tenth of a percent.
        $groups = DB::select(<<<'SQL'
WITH aggregated AS (
 SELECT p.currency, to_char(p.effective_date,'YYYY-MM') AS month, c.name AS category,
 -sum(CASE WHEN p.nature='income' THEN p.signed_minor ELSE 0 END) AS income,
 sum(CASE WHEN p.nature='expense' THEN p.signed_minor ELSE 0 END) AS expense
 FROM postings p
 LEFT JOIN categories c ON c.workspace_id=p.workspace_id AND c.id=p.category_id AND p.nature='expense'
 WHERE p.workspace_id=? AND p.effective_date BETWEEN ? AND ?
 GROUP BY GROUPING SETS ((p.currency),(p.currency,to_char(p.effective_date,'YYYY-MM')),(p.currency,c.name))
 HAVING grouping(c.name)=1 OR c.name IS NOT NULL
), ratios AS (
 SELECT *, (income-expense)*1000 AS numerator, nullif(income,0) AS denominator FROM aggregated
), rounded AS (
 SELECT *, div(numerator,denominator) AS quotient, abs(mod(numerator,denominator))*2 AS remainder FROM ratios
)
SELECT currency,month,category,income::text AS income,expense::text AS expense,(income-expense)::text AS net,
 ((quotient+CASE WHEN remainder>abs(denominator) OR (remainder=abs(denominator) AND mod(abs(quotient),2)=1)
 THEN sign(numerator)*sign(denominator) ELSE 0 END)*0.1)::text AS rate
FROM rounded ORDER BY currency,month,abs(expense) DESC,category
SQL, [$workspace, $from, $to]);
        $summary = [];
        foreach ($groups as $group) {
            if ($group->month !== null) {
                $summary[$group->currency]['months'][] = $group;
            } elseif ($group->category !== null) {
                $summary[$group->currency]['categories'][] = $group;
            } else {
                $summary[$group->currency]['total'] = $group;
            }
        }
        $accounts = Reports::balances(DB::table('accounts')->where('workspace_id', $workspace), $workspace, $to)->orderBy('position')->orderBy('id')->simplePaginate(8, ['*'], 'page')->appends(compact('from', 'to'));
        $recent = Reports::activity($workspace)->whereBetween('j.effective_date', [$from, $to])->limit(6)->get();

        return compact('summary', 'accounts', 'recent', 'from', 'to') + ['currencies' => DB::table('currencies')->pluck('exponent', 'code')];
    }
}
