<?php

use App\Domain\Recurring\Schedules;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
abort_unless($app->environment('testing') && config('modules.recurring.0'), 403);
$user = User::where('email', 'parallel@example.test')->firstOrFail();
$ws = $user->personalWorkspace()->id;
if ($argv[1] === 'seed') {
    Redis::del('recurring-barrier');
    app(Schedules::class)->change($user, ['action' => 'create', 'name' => 'Parallel', 'frequency' => 'weekly', 'anchor' => Schedules::today($user), 'kind' => 'income', 'currency' => 'MYR', 'automatic' => true, 'amount' => '10', 'account_id' => DB::table('accounts')->where('workspace_id', $ws)->value('id'), 'category_id' => DB::table('categories')->where('workspace_id', $ws)->value('id')]);
} elseif ($argv[1] === 'run') {
    Redis::incr('recurring-barrier');
    $deadline = time() + 10;
    while ((int) Redis::get('recurring-barrier') < 2) {
        if (time() > $deadline) {
            throw new RuntimeException('Missing worker');
        }
        usleep(10000);
    }
    app(Schedules::class)->catchUp();
} else {
    if (DB::table('recurring_occurrences')->where(['workspace_id' => $ws, 'status' => 'posted'])->count() !== 1 || DB::table('journal_entries')->where('workspace_id', $ws)->count() !== 2) {
        throw new RuntimeException('Recurring worker mismatch');
    }
    echo "Concurrent recurring workers passed\n";
}
