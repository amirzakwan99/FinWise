<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE commitments(
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(),workspace_id uuid NOT NULL REFERENCES workspaces,
 name varchar(80) NOT NULL,kind text NOT NULL CHECK(kind IN ('rent','utility','subscription','insurance','installment')),
 due_date date NOT NULL,currency varchar(3) NOT NULL REFERENCES currencies,amount_minor bigint NOT NULL CHECK(amount_minor>0),
 canceled_at timestamptz,created_at timestamptz NOT NULL DEFAULT now(),UNIQUE(workspace_id,id)
);
CREATE INDEX commitments_due ON commitments(workspace_id,due_date);
CREATE TABLE commitment_payments(
 id uuid PRIMARY KEY,workspace_id uuid NOT NULL,commitment_id uuid NOT NULL,entry_id uuid NOT NULL,
 amount_minor bigint NOT NULL CHECK(amount_minor>0),created_at timestamptz NOT NULL DEFAULT now(),
 FOREIGN KEY(workspace_id,commitment_id) REFERENCES commitments(workspace_id,id),
 FOREIGN KEY(workspace_id,entry_id) REFERENCES journal_entries(workspace_id,id),
 UNIQUE(workspace_id,commitment_id,entry_id)
);
CREATE INDEX commitment_entry ON commitment_payments(workspace_id,entry_id);
CREATE VIEW commitment_status AS
SELECT c.*,coalesce(sum(p.amount_minor) FILTER (WHERE r.id IS NULL),0) paid,
 c.amount_minor-coalesce(sum(p.amount_minor) FILTER (WHERE r.id IS NULL),0) remaining
FROM commitments c LEFT JOIN commitment_payments p ON p.workspace_id=c.workspace_id AND p.commitment_id=c.id
LEFT JOIN journal_entries r ON r.workspace_id=p.workspace_id AND r.reversal_of=p.entry_id AND r.status='posted'
GROUP BY c.id;
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW commitment_status; DROP TABLE commitment_payments,commitments');
    }
};
