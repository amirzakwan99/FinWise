<?php

declare(strict_types=1);

namespace App\Domain\Ledger;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class Reports
{
    public static function balances(Builder $accounts, string $workspace, ?string $through = null): Builder
    {
        $totals = DB::table('postings')->where('workspace_id', $workspace)->whereNotNull('account_id')->when($through, fn ($q) => $q->where('effective_date', '<=', $through))->groupBy('account_id')->selectRaw('account_id,sum(signed_minor) as total');

        return $accounts->leftJoinSub($totals, 'b', 'accounts.id', '=', 'b.account_id')->selectRaw("accounts.*, (coalesce(b.total,0)*CASE WHEN nature='liability' THEN -1 ELSE 1 END)::text as balance");
    }

    public static function activity(string $workspace): Builder
    {
        return DB::table('journal_entries as j')->join('transactions as t', 't.entry_id', '=', 'j.id')->where('j.workspace_id', $workspace)->where('j.status', 'posted')->orderByDesc('j.effective_date')->orderByDesc('j.created_at')->orderByDesc('j.id')->selectRaw('j.id,j.effective_date,j.currency,j.reversal_of,j.replacement_of,t.kind,t.note,(select sum(signed_minor)::text from journal_lines l where l.workspace_id=j.workspace_id and l.entry_id=j.id and signed_minor>0) as amount,(select r.id from journal_entries r where r.workspace_id=j.workspace_id and r.reversal_of=j.id) as reversed_by');
    }
}
