<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE import_templates(id uuid PRIMARY KEY DEFAULT gen_random_uuid(),workspace_id uuid NOT NULL REFERENCES workspaces,name varchar(80) NOT NULL,mapping jsonb NOT NULL,UNIQUE(workspace_id,name));
CREATE TABLE import_batches(id uuid PRIMARY KEY,workspace_id uuid NOT NULL REFERENCES workspaces,account_id uuid NOT NULL,category_id uuid NOT NULL,currency varchar(3) NOT NULL REFERENCES currencies,mapping jsonb NOT NULL,created_at timestamptz DEFAULT now(),
 FOREIGN KEY(workspace_id,account_id) REFERENCES accounts(workspace_id,id),FOREIGN KEY(workspace_id,category_id) REFERENCES categories(workspace_id,id),UNIQUE(workspace_id,id));
CREATE TABLE import_rows(id uuid PRIMARY KEY,workspace_id uuid NOT NULL,batch_id uuid NOT NULL,line integer NOT NULL,
 effective_date date,amount_minor bigint,note varchar(180),source char(64),fingerprint char(64),
 status text NOT NULL CHECK(status IN ('invalid','review','ready','queued','failed','posted','undone')),issue text,entry_id uuid,updated_at timestamptz DEFAULT now(),
 FOREIGN KEY(workspace_id,batch_id) REFERENCES import_batches(workspace_id,id),FOREIGN KEY(workspace_id,entry_id) REFERENCES journal_entries(workspace_id,id),UNIQUE(workspace_id,batch_id,line),UNIQUE(workspace_id,entry_id));
CREATE INDEX import_fingerprint ON import_rows(workspace_id,fingerprint);
CREATE INDEX import_source ON import_rows(workspace_id,source);
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE import_rows,import_batches,import_templates');
    }
};
