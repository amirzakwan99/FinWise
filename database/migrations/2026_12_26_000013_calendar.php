<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE calendar_events(id uuid PRIMARY KEY, workspace_id uuid NOT NULL REFERENCES workspaces,name varchar(100) NOT NULL,day date NOT NULL,local_time time,zone text NOT NULL,instant timestamptz, CHECK((instant IS NULL)=(local_time IS NULL)));
CREATE INDEX calendar_days ON calendar_events(workspace_id,day);
CREATE INDEX calendar_times ON calendar_events(workspace_id,instant);
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP TABLE calendar_events;
SQL);
    }
};
