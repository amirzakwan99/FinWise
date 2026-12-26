<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE manual_values(id uuid PRIMARY KEY,workspace_id uuid NOT NULL REFERENCES workspaces,name varchar(80) NOT NULL,as_of date NOT NULL,nature text NOT NULL CHECK(nature IN ('asset','liability')),amount bigint NOT NULL CHECK(amount>=0),currency varchar(3) NOT NULL REFERENCES currencies,UNIQUE(workspace_id,name,as_of));
CREATE TABLE worth_rates(id uuid PRIMARY KEY,workspace_id uuid NOT NULL REFERENCES workspaces,currency varchar(3) NOT NULL REFERENCES currencies,target varchar(3) NOT NULL REFERENCES currencies,as_of date NOT NULL,rate numeric(18,8) NOT NULL CHECK(rate>0 AND currency<>target),UNIQUE(workspace_id,currency,target,as_of));
CREATE TABLE worth_snapshots(workspace_id uuid NOT NULL REFERENCES workspaces,as_of date NOT NULL,target varchar(3) NOT NULL REFERENCES currencies,total numeric NOT NULL,items jsonb NOT NULL,covered int NOT NULL,item_count int NOT NULL,version int NOT NULL DEFAULT 1,PRIMARY KEY(workspace_id,as_of));
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP TABLE worth_snapshots, worth_rates, manual_values;
SQL);
    }
};
