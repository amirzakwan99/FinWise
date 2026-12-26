<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE report_exports(
id uuid PRIMARY KEY,workspace_id uuid NOT NULL,owner_id uuid NOT NULL,
kind text NOT NULL CHECK(kind IN('transactions','accounts','networth')),
format text NOT NULL CHECK(format IN('csv','xlsx','pdf')),
start_date date NOT NULL,end_date date NOT NULL CHECK(end_date>=start_date),account_id uuid,
status text NOT NULL DEFAULT 'queued' CHECK(status IN('queued','ready','failed')),
summary jsonb, created_at timestamptz NOT NULL DEFAULT now(),expires_at timestamptz NOT NULL,
FOREIGN KEY(workspace_id,owner_id) REFERENCES workspace_members(workspace_id,user_id),
FOREIGN KEY(workspace_id,account_id) REFERENCES accounts(workspace_id,id));
CREATE INDEX export_history ON report_exports(workspace_id,owner_id,created_at DESC);
CREATE INDEX export_expiry ON report_exports(expires_at);
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP TABLE report_exports;
SQL);
    }
};
