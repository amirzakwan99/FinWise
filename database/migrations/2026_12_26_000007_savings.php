<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE savings_goals(
 id uuid PRIMARY KEY,workspace_id uuid NOT NULL REFERENCES workspaces,name varchar(80) NOT NULL,deadline date NOT NULL,
 account_id uuid NOT NULL,currency varchar(3) NOT NULL,nature text NOT NULL DEFAULT 'asset' CHECK(nature='asset'),
 target bigint NOT NULL CHECK(target>0),archived_at timestamptz,created_at timestamptz DEFAULT now(),
 UNIQUE(workspace_id,id),FOREIGN KEY(workspace_id,account_id,currency,nature) REFERENCES accounts(workspace_id,id,currency,nature)
);
CREATE INDEX goals_account ON savings_goals(workspace_id,account_id);
CREATE TABLE goal_contributions(
 id uuid PRIMARY KEY,workspace_id uuid NOT NULL,goal_id uuid NOT NULL,entry_id uuid,amount bigint NOT NULL CHECK(amount<>0),
 created_at timestamptz NOT NULL DEFAULT now(),
 FOREIGN KEY(workspace_id,goal_id) REFERENCES savings_goals(workspace_id,id),
 FOREIGN KEY(workspace_id,entry_id) REFERENCES journal_entries(workspace_id,id),UNIQUE(workspace_id,entry_id)
);
CREATE INDEX contributions_goal ON goal_contributions(workspace_id,goal_id);
CREATE VIEW goal_progress AS SELECT g.*,coalesce(sum(c.amount) FILTER(WHERE r.id IS NULL),0) allocated
FROM savings_goals g LEFT JOIN goal_contributions c ON c.workspace_id=g.workspace_id AND c.goal_id=g.id
LEFT JOIN journal_entries r ON r.workspace_id=c.workspace_id AND r.reversal_of=c.entry_id AND r.status='posted'
GROUP BY g.id;
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW goal_progress; DROP TABLE goal_contributions,savings_goals');
    }
};
