<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE currencies(code varchar(3) PRIMARY KEY, exponent smallint NOT NULL CHECK(exponent BETWEEN 0 AND 3));
INSERT INTO currencies VALUES ('MYR',2),('JPY',0),('KWD',3),('USD',2),('SGD',2),('EUR',2);
ALTER TABLE security_events ADD subject_id uuid;
CREATE TABLE accounts (
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(), workspace_id uuid NOT NULL REFERENCES workspaces,
 name varchar(80) NOT NULL, currency varchar(3) NOT NULL REFERENCES currencies,
 kind text NOT NULL CHECK(kind IN ('asset','cash','wallet','liability')),
 nature text GENERATED ALWAYS AS (CASE WHEN kind='liability' THEN 'liability' ELSE 'asset' END) STORED,
 position integer NOT NULL DEFAULT 0, archived_at timestamptz, created_at timestamptz DEFAULT now(), updated_at timestamptz DEFAULT now(),
 UNIQUE(workspace_id,id), UNIQUE(workspace_id,name)
);
CREATE INDEX accounts_position ON accounts(workspace_id,position,id);
CREATE TABLE categories (
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(), workspace_id uuid NOT NULL REFERENCES workspaces,
 name varchar(80) NOT NULL, parent_id uuid, archived_at timestamptz, created_at timestamptz DEFAULT now(), updated_at timestamptz DEFAULT now(),
 UNIQUE(workspace_id,id), UNIQUE(workspace_id,name),
 FOREIGN KEY(workspace_id,parent_id) REFERENCES categories(workspace_id,id), CHECK(parent_id<>id)
);
CREATE INDEX categories_parent ON categories(workspace_id,parent_id);
CREATE TABLE tags (
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(), workspace_id uuid NOT NULL REFERENCES workspaces,
 name varchar(80) NOT NULL, archived_at timestamptz, created_at timestamptz DEFAULT now(), updated_at timestamptz DEFAULT now(),
 UNIQUE(workspace_id,id), UNIQUE(workspace_id,name)
);
CREATE OR REPLACE FUNCTION seed_categories() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 INSERT INTO categories(workspace_id,name) SELECT NEW.id,unnest(ARRAY['Food','Housing','Transport','Salary']);
 RETURN NEW;
END $$;
CREATE TRIGGER workspace_templates AFTER INSERT ON workspaces FOR EACH ROW EXECUTE FUNCTION seed_categories();
INSERT INTO categories(workspace_id,name) SELECT id,unnest(ARRAY['Food','Housing','Transport','Salary']) FROM workspaces;
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER workspace_templates ON workspaces; DROP FUNCTION seed_categories(); DROP TABLE tags,categories,accounts,currencies; ALTER TABLE security_events DROP COLUMN subject_id;');
    }
};
