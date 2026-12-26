<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE instruments(id uuid PRIMARY KEY,workspace_id uuid NOT NULL REFERENCES workspaces,account_id uuid NOT NULL,currency varchar(3) NOT NULL,nature text DEFAULT 'asset' NOT NULL CHECK(nature='asset'),kind text NOT NULL CHECK(kind IN('epf','asnb','th','gold','shares')),UNIQUE(workspace_id,id),UNIQUE(workspace_id,account_id),FOREIGN KEY(workspace_id,account_id,currency,nature) REFERENCES accounts(workspace_id,id,currency,nature));
CREATE TABLE investment_prices(id uuid PRIMARY KEY,workspace_id uuid NOT NULL,instrument_id uuid NOT NULL,as_of date NOT NULL,price numeric(18,8) NOT NULL CHECK(price>0),UNIQUE(workspace_id,instrument_id,as_of),FOREIGN KEY(workspace_id,instrument_id) REFERENCES instruments(workspace_id,id));
CREATE TABLE investment_trades(id uuid PRIMARY KEY,workspace_id uuid NOT NULL,instrument_id uuid NOT NULL,entry_id uuid NOT NULL,seq bigint GENERATED ALWAYS AS IDENTITY,kind text NOT NULL CHECK(kind IN('buy','contribution','sell','dividend','fee')),quantity numeric(18,8) NOT NULL CHECK(quantity>=0),price numeric(18,8),amount bigint NOT NULL CHECK(amount>0),UNIQUE(workspace_id,entry_id),FOREIGN KEY(workspace_id,instrument_id) REFERENCES instruments(workspace_id,id),FOREIGN KEY(workspace_id,entry_id) REFERENCES journal_entries(workspace_id,id));
CREATE INDEX trade_history ON investment_trades(workspace_id,instrument_id,seq);
CREATE OR REPLACE FUNCTION portfolio_round(n numeric,d numeric) RETURNS numeric LANGUAGE sql IMMUTABLE STRICT AS $$
 SELECT div(n,d)+CASE WHEN mod(n,d)*2>d OR (mod(n,d)*2=d AND mod(div(n,d),2)=1) THEN 1 ELSE 0 END
$$;
CREATE OR REPLACE FUNCTION holding(w uuid,i uuid,day_end date) RETURNS TABLE(units numeric,basis numeric,realized numeric,distributions numeric,fees numeric,valid boolean,market numeric,priced date) LANGUAGE plpgsql STABLE AS $$
DECLARE t record; removed numeric;
BEGIN
 units:=0; basis:=0; realized:=0; distributions:=0; fees:=0; valid:=true;
 FOR t IN SELECT x.* FROM investment_trades x JOIN journal_entries j ON j.id=x.entry_id AND j.workspace_id=w
 WHERE x.workspace_id=w AND x.instrument_id=i AND j.status='posted' AND j.effective_date<=day_end
 AND NOT EXISTS(SELECT FROM journal_entries r WHERE r.workspace_id=w AND r.reversal_of=j.id AND r.status='posted')
 ORDER BY j.effective_date,x.seq LOOP
 CASE t.kind
 WHEN 'sell' THEN
 IF units<t.quantity THEN valid:=false; EXIT; END IF;
 removed:=portfolio_round(basis*t.quantity,units);
 units:=units-t.quantity; basis:=basis-removed; realized:=realized+t.amount-removed;
 WHEN 'fee' THEN fees:=fees+t.amount;
 WHEN 'dividend' THEN distributions:=distributions+t.amount;
 ELSE units:=units+t.quantity; basis:=basis+t.amount;
 END CASE;
 END LOOP;
 SELECT p.as_of,portfolio_round(units*p.price*power(10::numeric,c.exponent::numeric),1) INTO priced,market
 FROM investment_prices p JOIN instruments a ON a.id=p.instrument_id JOIN currencies c ON c.code=a.currency
 WHERE p.workspace_id=w AND p.instrument_id=i AND p.as_of<=day_end ORDER BY p.as_of DESC LIMIT 1;
 IF units=0 THEN market:=0; END IF;
 IF NOT valid THEN market:=NULL; END IF;
 RETURN NEXT;
END $$;
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP FUNCTION holding(uuid,uuid,date),portfolio_round(numeric,numeric);
DROP TABLE investment_trades, investment_prices, instruments;
SQL);
    }
};
