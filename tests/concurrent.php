<?php

use App\Domain\Identity\CreateUser;
use App\Domain\Ledger\Post;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
abort_unless($app->environment('testing'), 403);
$email = 'parallel@example.test';
if ($argv[1] === 'seed') {
    $user = app(CreateUser::class)->provision(['name' => 'Parallel', 'email' => $email, 'password' => 'demo-parallel-only', 'password_confirmation' => 'demo-parallel-only'], true);
    DB::table('accounts')->insert(['workspace_id' => $user->personalWorkspace()->id, 'currency' => 'MYR', 'name' => 'Cash', 'kind' => 'cash']);
    Redis::del('test-barrier');
    exit;
}
$user = User::where('email', $email)->firstOrFail();
$ws = $user->personalWorkspace()->id;
if ($argv[1] === 'post') {
    Redis::incr('test-barrier');
    $deadline = time() + 10;
    while ((int) Redis::get('test-barrier') < 2) {
        if (time() > $deadline) {
            throw new RuntimeException('Retry barrier timed out');
        }
        usleep(10000);
    }
    app(Post::class)->execute($user, ['key' => $ws, 'account_id' => DB::table('accounts')->where('workspace_id', $ws)->value('id'), 'currency' => 'MYR', 'effective_date' => '2024-02-29', 'kind' => 'opening', 'amount' => '500.00']);
    exit;
}
if (DB::table('journal_entries')->where('workspace_id', $ws)->count() !== 1 || DB::table('postings')->where('workspace_id', $ws)->count() !== 2) {
    throw new RuntimeException('Duplicate or missing posting');
}
$pdo = DB::connection()->getPdo();
$pdo->beginTransaction();
$id = (string) Str::uuid();
DB::table('journal_entries')->insert(['workspace_id' => $ws, 'id' => $id, 'currency' => 'MYR', 'effective_date' => '2024-02-29', 'idempotency_key' => (string) Str::uuid(), 'payload_hash' => str_repeat('0', 64)]);
DB::table('journal_lines')->insert(['workspace_id' => $ws, 'entry_id' => $id, 'ledger_id' => DB::table('ledger_accounts')->where('workspace_id', $ws)->value('id'), 'currency' => 'MYR', 'signed_minor' => 42]);
DB::table('journal_entries')->where('id', $id)->update(['status' => 'posted']);
try {
    $pdo->commit();
    throw new RuntimeException('Unbalanced commit succeeded');
} catch (PDOException $e) {
    if ($e->getCode() !== 'P0001' || DB::table('journal_entries')->where('id', $id)->exists()) {
        throw $e;
    }
}
echo "Concurrent retry and deferred commit checks passed\n";
