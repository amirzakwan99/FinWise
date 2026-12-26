<?php

declare(strict_types=1);

namespace App\Domain\Analytics;

use Illuminate\Support\Facades\DB;

final class Trends
{
    /** @return array<int,object> */
    public function read(string $workspace, int $year, ?string $category = null): array
    {
        return DB::select(<<<'SQL'
WITH rows AS (
 SELECT currency,to_char(effective_date,'YYYY') yr,to_char(effective_date,'YYYY-MM') mon,
 CASE WHEN nature='income' THEN -signed_minor ELSE 0 END income,
 CASE WHEN nature='expense' THEN signed_minor ELSE 0 END expense,
 CASE WHEN nature='expense' AND category_id=? THEN signed_minor ELSE 0 END selected
 FROM postings WHERE workspace_id=? AND effective_date BETWEEN ? AND ?
), totals AS (
 SELECT currency,yr,mon,sum(income) i,sum(expense) e,sum(selected) selected
 FROM rows GROUP BY GROUPING SETS ((currency,yr),(currency,yr,mon))
 HAVING grouping(mon)=1 OR yr=?
), ratios AS (
 SELECT *,div(e*1000,nullif(i,0)) q,abs(mod(e*1000,nullif(i,0)))*2 r FROM totals
), rounded AS (
 SELECT *,q+CASE WHEN r>abs(i) OR (r=abs(i) AND mod(abs(q),2)=1) THEN sign(e)*sign(i) ELSE 0 END ratio FROM ratios
)
SELECT currency,coalesce(mon,yr) period,i::text income,e::text expense,(i-e)::text net,selected::text,
 (ratio*0.1)::text expense_ratio,((1000-ratio)*0.1)::text savings_rate
FROM rounded ORDER BY currency,period
SQL, [$category, $workspace, ($year - 4).'-01-01', $year.'-12-31', (string) $year]);
    }
}
