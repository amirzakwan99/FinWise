<?php

use App\Domain\Analytics\Trends;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
abort_unless($app->environment('testing') && getenv('DISPOSABLE_BENCHMARK') === 'yes', 403);
$ws = User::where('email', 'a@load.test')->firstOrFail()->personalWorkspace()->id;
DB::enableQueryLog();
$rows = (new Trends)->read($ws, 2024);
if ($rows[0]->expense !== '6150000') {
    throw new RuntimeException('Fixture mismatch');
}
$q = DB::getQueryLog()[0];
foreach (DB::select('EXPLAIN (ANALYZE,BUFFERS) '.$q['query'], $q['bindings']) as $line) {
    echo str_replace($ws, 'fixture', array_values((array) $line)[0])."\n";
}
