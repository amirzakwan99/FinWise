<?php

declare(strict_types=1);

namespace App\Domain\Networth;

use App\Support\Capabilities;
use Illuminate\Support\Facades\DB;

final class Snapshots
{
    public function daily(): void
    {
        $pending = DB::table('workspaces as w')->join('user_settings as s', 's.user_id', '=', 'w.owner_id')->selectRaw('w.id,(now() at time zone s.timezone)::date as day')->whereRaw('not exists(select from worth_snapshots x where x.workspace_id=w.id and x.as_of=(now() at time zone s.timezone)::date)')->orderBy('w.id')->limit(10)->get();
        foreach ($pending as $row) {
            DB::transaction(function () use ($row) {
                DB::table('workspaces')->where('id', $row->id)->lockForUpdate()->firstOrFail();
                $history = DB::table('worth_snapshots')->where('workspace_id', $row->id);
                if (! (clone $history)->where('as_of', $row->day)->exists()) {
                    $this->save($row->id, $row->day, $history->orderByDesc('as_of')->value('target') ?? 'MYR');
                }
            });
        }
    }

    public function save(string $ws, string $date, string $target): void
    {
        $modules = Capabilities::installed();
        $joins = '';
        $source = "'ledger'::text";
        $value = 'p.balance';
        $stamp = 'NULL::date';
        if (isset($modules['debts'])) {
            $joins .= ' LEFT JOIN loans l ON l.workspace_id=a.workspace_id AND l.account_id=a.id ';
            $source = "CASE WHEN l.id IS NOT NULL THEN 'loan' ELSE $source END";
        }
        if (isset($modules['investments'])) {
            $joins .= ' LEFT JOIN instruments i ON i.workspace_id=a.workspace_id AND i.account_id=a.id LEFT JOIN LATERAL holding(a.workspace_id,i.id,b.d) h ON i.id IS NOT NULL ';
            $source = "CASE WHEN i.id IS NOT NULL THEN 'market' ELSE $source END";
            $value = 'CASE WHEN i.id IS NOT NULL THEN h.market ELSE p.balance END';
            $stamp = 'h.priced';
        }
        // All sources use one statement snapshot. Convert each signed item half-even.
        DB::statement(<<<SQL
WITH bounds AS (SELECT ?::uuid w, ?::date d, ?::varchar dest),
balances AS (SELECT account_id,sum(signed_minor) balance FROM postings,bounds WHERE workspace_id=w AND effective_date<=d AND account_id IS NOT NULL GROUP BY account_id),
manual AS (SELECT DISTINCT ON (name) name,currency,CASE WHEN nature='liability' THEN -amount ELSE amount END AS balance,as_of FROM manual_values,bounds WHERE workspace_id=w AND as_of<=d ORDER BY name,as_of DESC),
sources AS (
 SELECT a.name,a.currency,$source AS source,$value AS balance,$stamp AS valued FROM bounds b JOIN accounts a ON a.workspace_id=b.w JOIN balances p ON p.account_id=a.id $joins
 UNION ALL SELECT name,currency,'manual',balance,as_of FROM manual WHERE balance<>0
), inputs AS (
 SELECT s.*,fx.as_of quoted,fx.rate,abs(balance)*CASE WHEN s.currency=b.dest THEN 1 ELSE fx.rate END *power(10::numeric,c2.exponent::numeric) n,power(10::numeric,c.exponent::numeric) den,b.d
 FROM sources s CROSS JOIN bounds b JOIN currencies c ON c.code=s.currency JOIN currencies c2 ON c2.code=b.dest
 LEFT JOIN LATERAL (SELECT as_of,rate FROM worth_rates WHERE workspace_id=b.w AND currency=s.currency AND target=b.dest AND as_of<=b.d ORDER BY as_of DESC LIMIT 1) fx ON true
), converted AS (
 SELECT *,sign(balance)*(div(n,den)+CASE WHEN mod(n,den)*2>den OR (mod(n,den)*2=den AND mod(div(n,den),2)=1) THEN 1 ELSE 0 END) AS converted FROM inputs
)
INSERT INTO worth_snapshots(workspace_id,as_of,target,total,covered,item_count,items)
SELECT (SELECT w FROM bounds),(SELECT d FROM bounds),(SELECT dest FROM bounds),coalesce(sum(converted),0),count(converted),count(*),
coalesce(jsonb_agg(jsonb_build_object('name',name,'source',source,'currency',currency,'amount',balance::text,'converted',converted::text,'valued',valued,'quoted',quoted,'rate',rate::text,'stale',coalesce(valued<d-30,false) OR coalesce(quoted<d-30,false)) ORDER BY source,name,currency,balance),'[]'::jsonb)
FROM converted
ON CONFLICT(workspace_id,as_of) DO UPDATE SET target=excluded.target,total=excluded.total,items=excluded.items,covered=excluded.covered,item_count=excluded.item_count,version=worth_snapshots.version+1
SQL, [$ws, $date, $target]);
    }
}
