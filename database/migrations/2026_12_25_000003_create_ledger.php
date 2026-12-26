<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE accounts ADD CONSTRAINT account_mapping UNIQUE(workspace_id,id,currency,nature);
CREATE TABLE ledger_accounts (
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(), workspace_id uuid NOT NULL REFERENCES workspaces,
 currency varchar(3) NOT NULL REFERENCES currencies, nature text NOT NULL, account_id uuid, category_id uuid,
 UNIQUE(workspace_id,id,currency),
 UNIQUE NULLS NOT DISTINCT(workspace_id,account_id,category_id,nature,currency),
 FOREIGN KEY(workspace_id,account_id,currency,nature) REFERENCES accounts(workspace_id,id,currency,nature),
 FOREIGN KEY(workspace_id,category_id) REFERENCES categories(workspace_id,id),
 CHECK((nature IN ('asset','liability') AND account_id IS NOT NULL AND category_id IS NULL)
 OR (nature IN ('income','expense') AND account_id IS NULL AND category_id IS NOT NULL)
 OR (nature='equity' AND account_id IS NULL AND category_id IS NULL))
);
CREATE TABLE journal_entries (
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(), workspace_id uuid NOT NULL REFERENCES workspaces,
 status text NOT NULL DEFAULT 'draft' CHECK(status IN ('draft','posted')),
 effective_date date NOT NULL, created_at timestamptz NOT NULL DEFAULT now(),
 currency varchar(3) NOT NULL REFERENCES currencies, idempotency_key uuid NOT NULL, payload_hash char(64) NOT NULL,
 reversal_of uuid, replacement_of uuid,
 UNIQUE(workspace_id,id), UNIQUE(workspace_id,id,currency), UNIQUE(workspace_id,idempotency_key),
 UNIQUE(workspace_id,reversal_of), UNIQUE(workspace_id,replacement_of),
 FOREIGN KEY(workspace_id,reversal_of,currency) REFERENCES journal_entries(workspace_id,id,currency),
 FOREIGN KEY(workspace_id,replacement_of) REFERENCES journal_entries(workspace_id,id),
 CHECK(num_nonnulls(reversal_of,replacement_of)<=1 AND id IS DISTINCT FROM reversal_of AND id IS DISTINCT FROM replacement_of)
);
CREATE INDEX journal_period ON journal_entries(workspace_id,effective_date DESC,created_at DESC,id DESC) WHERE status='posted';
CREATE TABLE journal_lines (
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(), workspace_id uuid NOT NULL, entry_id uuid NOT NULL, ledger_id uuid NOT NULL,
 currency varchar(3) NOT NULL, signed_minor bigint NOT NULL CHECK(signed_minor<>0 AND signed_minor BETWEEN -999999999999999999 AND 999999999999999999),
 FOREIGN KEY(workspace_id,entry_id,currency) REFERENCES journal_entries(workspace_id,id,currency),
 FOREIGN KEY(workspace_id,ledger_id,currency) REFERENCES ledger_accounts(workspace_id,id,currency)
);
CREATE INDEX lines_entry ON journal_lines(workspace_id,entry_id);
CREATE INDEX lines_account ON journal_lines(workspace_id,ledger_id,entry_id);
CREATE TABLE transactions (
 workspace_id uuid NOT NULL,entry_id uuid NOT NULL,kind text NOT NULL CHECK(kind IN ('income','expense','refund','transfer','opening','reversal')),
 note varchar(180), PRIMARY KEY(workspace_id,entry_id),
 FOREIGN KEY(workspace_id,entry_id) REFERENCES journal_entries(workspace_id,id)
);
CREATE TABLE transaction_tags (
 workspace_id uuid NOT NULL, entry_id uuid NOT NULL, tag_id uuid NOT NULL,
 PRIMARY KEY(workspace_id,entry_id,tag_id), FOREIGN KEY(workspace_id,entry_id) REFERENCES transactions,
 FOREIGN KEY(workspace_id,tag_id) REFERENCES tags(workspace_id,id)
);
CREATE TABLE attachments (
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(),workspace_id uuid NOT NULL,entry_id uuid NOT NULL,
 mime text NOT NULL CHECK(mime IN ('image/png','image/jpeg')), content text NOT NULL CHECK(length(content)<=1048576),
 UNIQUE(workspace_id,entry_id), FOREIGN KEY(workspace_id,entry_id) REFERENCES transactions
);
CREATE OR REPLACE FUNCTION guard_journal() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF TG_TABLE_NAME='journal_entries' THEN
   IF OLD.status='draft' AND TG_OP='UPDATE' AND NEW.status='posted' AND (to_jsonb(NEW)-'status')=(to_jsonb(OLD)-'status') THEN RETURN NEW; END IF;
 ELSIF TG_OP='INSERT' THEN
   PERFORM 1 FROM journal_entries WHERE workspace_id=NEW.workspace_id AND id=NEW.entry_id AND status='draft' FOR UPDATE;
   IF FOUND THEN RETURN NEW; END IF;
 END IF;
 RAISE EXCEPTION 'immutable journal';
END $$;
CREATE TRIGGER entry_guard BEFORE UPDATE OR DELETE ON journal_entries FOR EACH ROW EXECUTE FUNCTION guard_journal();
CREATE TRIGGER mapping_guard BEFORE UPDATE OR DELETE ON ledger_accounts FOR EACH ROW EXECUTE FUNCTION guard_journal();
CREATE TRIGGER line_guard BEFORE INSERT OR UPDATE OR DELETE ON journal_lines FOR EACH ROW EXECUTE FUNCTION guard_journal();
CREATE TRIGGER transaction_guard BEFORE INSERT OR UPDATE OR DELETE ON transactions FOR EACH ROW EXECUTE FUNCTION guard_journal();
CREATE TRIGGER tag_guard BEFORE INSERT OR UPDATE OR DELETE ON transaction_tags FOR EACH ROW EXECUTE FUNCTION guard_journal();
CREATE TRIGGER file_guard BEFORE INSERT OR UPDATE OR DELETE ON attachments FOR EACH ROW EXECUTE FUNCTION guard_journal();
CREATE OR REPLACE FUNCTION check_posting() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF NEW.status='posted' AND NOT EXISTS (
 SELECT 1 FROM journal_lines WHERE workspace_id=NEW.workspace_id AND entry_id=NEW.id
 GROUP BY currency HAVING count(*)>=2 AND sum(signed_minor)=0
 ) THEN RAISE EXCEPTION 'empty or unbalanced journal'; END IF;
 RETURN NULL;
END $$;
CREATE CONSTRAINT TRIGGER balanced AFTER INSERT OR UPDATE ON journal_entries DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION check_posting();
CREATE VIEW postings AS
 SELECT j.workspace_id,j.id AS entry_id,j.currency,j.effective_date,j.created_at,l.signed_minor,a.nature,a.account_id,a.category_id
 FROM journal_entries j JOIN journal_lines l ON j.workspace_id=l.workspace_id AND j.id=l.entry_id
 JOIN ledger_accounts a ON a.workspace_id=l.workspace_id AND a.id=l.ledger_id WHERE j.status='posted';
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW postings; DROP TABLE attachments,transaction_tags,transactions,journal_lines,journal_entries,ledger_accounts; DROP FUNCTION guard_journal(),check_posting(); ALTER TABLE accounts DROP CONSTRAINT account_mapping;');
    }
};
