<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE loans(id uuid PRIMARY KEY,workspace_id uuid NOT NULL REFERENCES workspaces,account_id uuid NOT NULL,currency varchar(3) NOT NULL,
 nature text NOT NULL DEFAULT 'liability' CHECK(nature='liability'),principal bigint NOT NULL CHECK(principal>0),
 rate integer NOT NULL CHECK(rate BETWEEN 0 AND 10000),months integer NOT NULL CHECK(months BETWEEN 1 AND 480),first_due date NOT NULL,
 created_at timestamptz DEFAULT now(),UNIQUE(workspace_id,id),UNIQUE(workspace_id,account_id),
 FOREIGN KEY(workspace_id,account_id,currency,nature) REFERENCES accounts(workspace_id,id,currency,nature));
CREATE TABLE loan_installments(id uuid PRIMARY KEY DEFAULT gen_random_uuid(),workspace_id uuid NOT NULL,loan_id uuid NOT NULL,number integer NOT NULL,due_date date NOT NULL,amount bigint NOT NULL,interest bigint NOT NULL,manual boolean DEFAULT false,UNIQUE(workspace_id,loan_id,number),FOREIGN KEY(workspace_id,loan_id) REFERENCES loans(workspace_id,id));
CREATE TABLE loan_payments(id uuid PRIMARY KEY,workspace_id uuid NOT NULL,loan_id uuid NOT NULL,principal bigint NOT NULL CHECK(principal>0),interest bigint NOT NULL CHECK(interest>=0),fee bigint NOT NULL CHECK(fee>=0),entry_id uuid NOT NULL,created_at timestamptz DEFAULT now(),
 UNIQUE(workspace_id,entry_id),FOREIGN KEY(workspace_id,entry_id) REFERENCES journal_entries(workspace_id,id),FOREIGN KEY(workspace_id,loan_id) REFERENCES loans(workspace_id,id));
CREATE INDEX loan_history ON loan_payments(workspace_id,loan_id);
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE loan_payments,loan_installments,loans');
    }
};
