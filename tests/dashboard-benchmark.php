<?php

// Only run against an isolated test database with the current schema.
use App\Domain\Dashboard\Overview;
use App\Domain\Identity\CreateUser;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
abort_unless($app->environment('testing') && getenv('DISPOSABLE_BENCHMARK') === 'yes', 403);
if ($argv[1] === 'seed') {
    Redis::del('read-barrier');
    foreach (['a', 'b'] as $label) {
        $user = app(CreateUser::class)->provision(['name' => 'Benchmark', 'email' => $label.'@load.test', 'password' => 'benchmark-only-example', 'password_confirmation' => 'benchmark-only-example'], true);
        $ws = $user->personalWorkspace()->id;
        DB::table('accounts')->insert(['workspace_id' => $ws, 'currency' => 'MYR', 'kind' => 'cash', 'name' => 'Cash']);
        DB::statement('INSERT INTO ledger_accounts(workspace_id,currency,nature,account_id) SELECT workspace_id,currency,nature,id FROM accounts WHERE workspace_id=?', [$ws]);
        DB::statement("INSERT INTO ledger_accounts(workspace_id,currency,nature,category_id) SELECT workspace_id,'MYR','expense',id FROM categories WHERE workspace_id=? LIMIT 1", [$ws]);
        for ($i = 0; $i < 50; $i++) {
            DB::transaction(function () use ($ws) {
                DB::statement("INSERT INTO journal_entries(workspace_id,currency,effective_date,idempotency_key,payload_hash) SELECT ?,'MYR',date '2024-01-01'+(n%365),gen_random_uuid(),repeat('0',64) FROM generate_series(1,1000) n", [$ws]);
                DB::statement("INSERT INTO transactions(workspace_id,entry_id,kind) SELECT workspace_id,id,'expense' FROM journal_entries WHERE workspace_id=? AND status='draft'", [$ws]);
                DB::statement("INSERT INTO journal_lines(workspace_id,entry_id,ledger_id,currency,signed_minor) SELECT j.workspace_id,j.id,l.id,'MYR',CASE WHEN l.nature='expense' THEN 123 ELSE -123 END FROM journal_entries j JOIN ledger_accounts l ON l.workspace_id=j.workspace_id WHERE j.workspace_id=? AND j.status='draft'", [$ws]);
                DB::statement("UPDATE journal_entries SET status='posted' WHERE workspace_id=? AND status='draft'", [$ws]);
            });
        }
    }
    foreach (['journal_entries', 'journal_lines', 'transactions', 'ledger_accounts'] as $table) {
        DB::statement("ANALYZE $table");
    }
    echo "Seeded 100000 entries\n";
    exit;
}
$ws = User::where('email', $argv[1].'@load.test')->firstOrFail()->personalWorkspace()->id;
Redis::incr('read-barrier');
$deadline = time() + 15;
while ((int) Redis::get('read-barrier') < 2) {
    if (time() > $deadline) {
        throw new RuntimeException('Missing reader');
    }
    usleep(10000);
}
$reader = new Overview;
for ($i = 0; $i < 20; $i++) {
    $start = hrtime(true);
    $result = $reader->read($ws, '2024-02-01', '2024-02-29');
    $times[] = intdiv(hrtime(true) - $start, 1000000);
    if (count($result['recent']) !== 6 || $result['accounts'][0]->balance !== '-1100850') {
        throw new RuntimeException('Fixture mismatch');
    }
}
sort($times);
echo "Reader $argv[1] p95 {$times[18]} ms, PHP peak ".memory_get_peak_usage(true)." bytes\n";
if ($argv[1] === 'a') {
    DB::enableQueryLog();
    $reader->read($ws, '2024-02-01', '2024-02-29');
    $queries = DB::getQueryLog();
    foreach ($queries as $query) {
        foreach (DB::select('EXPLAIN (ANALYZE,BUFFERS) '.$query['query'], $query['bindings']) as $line) {
            echo preg_replace('/[a-f0-9-]{36}/', 'fixture', (array_values((array) $line))[0])."\n";
        }
    }
}
