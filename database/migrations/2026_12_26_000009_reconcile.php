<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE reconciliations(id uuid PRIMARY KEY,workspace_id uuid NOT NULL REFERENCES workspaces,account_id uuid NOT NULL,
 currency varchar(3) NOT NULL,nature text NOT NULL,start_date date NOT NULL,end_date date NOT NULL CHECK(end_date>=start_date),
 opening bigint NOT NULL,closing bigint NOT NULL,reopened_from uuid,created_at timestamptz DEFAULT now(),
 UNIQUE(workspace_id,id),UNIQUE(workspace_id,reopened_from),
 FOREIGN KEY(workspace_id,account_id,currency,nature) REFERENCES accounts(workspace_id,id,currency,nature),
 FOREIGN KEY(workspace_id,reopened_from) REFERENCES reconciliations(workspace_id,id));
CREATE INDEX statements_dates ON reconciliations(workspace_id,account_id,start_date,end_date);
CREATE TABLE reconciliation_lines(workspace_id uuid NOT NULL,session_id uuid NOT NULL,entry_id uuid NOT NULL,
 PRIMARY KEY(workspace_id,session_id,entry_id),FOREIGN KEY(workspace_id,entry_id) REFERENCES journal_entries(workspace_id,id),
 FOREIGN KEY(workspace_id,session_id) REFERENCES reconciliations(workspace_id,id));
CREATE TABLE reconciliation_closures(workspace_id uuid NOT NULL,session_id uuid NOT NULL,actor uuid NOT NULL,closed_at timestamptz DEFAULT clock_timestamp(),
 PRIMARY KEY(workspace_id,session_id),FOREIGN KEY(workspace_id,session_id) REFERENCES reconciliations(workspace_id,id),
 FOREIGN KEY(workspace_id,actor) REFERENCES workspace_members(workspace_id,user_id));
CREATE OR REPLACE FUNCTION protect_statement() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF TG_TABLE_NAME='reconciliation_lines' AND TG_OP<>'UPDATE' THEN
 PERFORM 1 FROM reconciliations WHERE id=coalesce(NEW.session_id,OLD.session_id) FOR UPDATE;
 IF NOT EXISTS(SELECT 1 FROM reconciliation_closures WHERE session_id=coalesce(NEW.session_id,OLD.session_id)) THEN
 RETURN coalesce(NEW,OLD);
 END IF;
 END IF;
 RAISE EXCEPTION 'immutable statement';
END $$;
CREATE TRIGGER freeze_statement BEFORE UPDATE OR DELETE ON reconciliations FOR EACH ROW EXECUTE FUNCTION protect_statement();
CREATE TRIGGER freeze_close BEFORE UPDATE OR DELETE ON reconciliation_closures FOR EACH ROW EXECUTE FUNCTION protect_statement();
CREATE TRIGGER freeze_lines BEFORE INSERT OR UPDATE OR DELETE ON reconciliation_lines FOR EACH ROW EXECUTE FUNCTION protect_statement();
CREATE VIEW reconciliation_status AS SELECT s.*,c.closed_at,c.actor,a.name,
 (s.closing::numeric-s.opening-coalesce(sum(p.signed_minor),0)*CASE WHEN s.nature='liability' THEN -1 ELSE 1 END)::text discrepancy,
 coalesce(bool_or(r.id IS NOT NULL AND NOT EXISTS(SELECT 1 FROM reconciliation_lines z WHERE z.workspace_id=s.workspace_id AND z.session_id=s.id AND z.entry_id=r.id)),false) review,
 EXISTS(SELECT 1 FROM reconciliations x WHERE x.workspace_id=s.workspace_id AND x.reopened_from=s.id) superseded
 FROM reconciliations s JOIN accounts a ON a.id=s.account_id
 LEFT JOIN reconciliation_closures c ON c.workspace_id=s.workspace_id AND c.session_id=s.id
 LEFT JOIN reconciliation_lines l ON l.workspace_id=s.workspace_id AND l.session_id=s.id
 LEFT JOIN postings p ON p.workspace_id=s.workspace_id AND p.entry_id=l.entry_id AND p.account_id=s.account_id
 LEFT JOIN journal_entries r ON r.workspace_id=s.workspace_id AND r.reversal_of=l.entry_id AND r.status='posted'
 GROUP BY s.id,c.closed_at,c.actor,a.name;
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW reconciliation_status; DROP TABLE reconciliation_closures,reconciliation_lines,reconciliations; DROP FUNCTION protect_statement()');
    }
};
