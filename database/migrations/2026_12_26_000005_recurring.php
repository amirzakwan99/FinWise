<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE recurring_transactions (
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(), workspace_id uuid NOT NULL REFERENCES workspaces,
 name varchar(80) NOT NULL, frequency text NOT NULL CHECK(frequency IN ('daily','weekly','monthly','yearly')),
 anchor date NOT NULL, next_date date NOT NULL, paused boolean NOT NULL DEFAULT false, automatic boolean NOT NULL DEFAULT false,
 kind text NOT NULL CHECK(kind IN ('income','expense')), amount_minor bigint NOT NULL CHECK(amount_minor BETWEEN 1 AND 999999999999999999),
 currency varchar(3) NOT NULL REFERENCES currencies, account_id uuid NOT NULL, category_id uuid NOT NULL,
 created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(),
 UNIQUE(workspace_id,id), FOREIGN KEY(workspace_id,account_id) REFERENCES accounts(workspace_id,id),
 FOREIGN KEY(workspace_id,category_id) REFERENCES categories(workspace_id,id)
);
CREATE INDEX recurring_due ON recurring_transactions(next_date,id) WHERE NOT paused;
CREATE TABLE recurring_occurrences (
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(), workspace_id uuid NOT NULL, schedule_id uuid NOT NULL,
 scheduled_date date NOT NULL, payload jsonb NOT NULL, status text NOT NULL DEFAULT 'pending' CHECK(status IN ('pending','failed','posted','skipped')),
 entry_id uuid, created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(),
 FOREIGN KEY(workspace_id,schedule_id) REFERENCES recurring_transactions(workspace_id,id),
 FOREIGN KEY(workspace_id,entry_id) REFERENCES journal_entries(workspace_id,id),
 UNIQUE(workspace_id,schedule_id,scheduled_date), UNIQUE(workspace_id,entry_id),
 CHECK((status='posted')=(entry_id IS NOT NULL))
);
CREATE INDEX occurrences_dates ON recurring_occurrences(workspace_id,scheduled_date,id);
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE recurring_occurrences,recurring_transactions');
    }
};
