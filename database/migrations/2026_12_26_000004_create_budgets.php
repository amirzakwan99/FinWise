<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE budgets (
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
 workspace_id uuid NOT NULL REFERENCES workspaces,
 period date NOT NULL CHECK(extract(day FROM period)=1),
 currency varchar(3) NOT NULL REFERENCES currencies,
 created_at timestamptz NOT NULL DEFAULT now(),
 UNIQUE(workspace_id,id), UNIQUE(workspace_id,period,currency)
);
CREATE TABLE budget_categories (
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
 workspace_id uuid NOT NULL,
 budget_id uuid NOT NULL,
 category_id uuid NOT NULL,
 limit_minor bigint NOT NULL CHECK(limit_minor BETWEEN 1 AND 999999999999999999),
 carry_minor bigint NOT NULL DEFAULT 0 CHECK(carry_minor BETWEEN 0 AND 999999999999999999),
 snapshot_at timestamptz,
 revision integer NOT NULL DEFAULT 1,
 created_at timestamptz NOT NULL DEFAULT now(),
 updated_at timestamptz NOT NULL DEFAULT now(),
 CHECK(snapshot_at IS NOT NULL OR carry_minor=0),
 UNIQUE(workspace_id,budget_id,category_id),
 FOREIGN KEY(workspace_id,budget_id) REFERENCES budgets(workspace_id,id),
 FOREIGN KEY(workspace_id,category_id) REFERENCES categories(workspace_id,id)
);
CREATE INDEX budget_category_lookup ON budget_categories(workspace_id,category_id);

-- Live local warnings. Every expense posting joins at most one exact category
-- per period. Later refunds and corrections immediately clear stale warnings.
CREATE VIEW budget_status AS
SELECT b.workspace_id,b.period,b.currency,l.id,l.category_id,l.revision,l.snapshot_at,
 l.limit_minor,l.carry_minor,l.limit_minor+l.carry_minor AS available_minor,
 coalesce(sum(p.signed_minor),0) AS used_minor,
 l.limit_minor+l.carry_minor-coalesce(sum(p.signed_minor),0) AS remaining_minor,
 CASE WHEN coalesce(sum(p.signed_minor),0)>l.limit_minor+l.carry_minor THEN 'over'
 WHEN sum(p.signed_minor)=l.limit_minor+l.carry_minor THEN 'reached' END AS warning
FROM budgets b JOIN budget_categories l ON l.workspace_id=b.workspace_id AND l.budget_id=b.id
LEFT JOIN postings p ON p.workspace_id=b.workspace_id AND p.currency=b.currency
 AND p.category_id=l.category_id AND p.nature='expense'
 AND p.effective_date>=b.period AND p.effective_date<(b.period+interval '1 month')::date
GROUP BY b.workspace_id,b.period,b.currency,l.id;
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW budget_status; DROP TABLE budget_categories,budgets;');
    }
};
