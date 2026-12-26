<?php

use App\Domain\Identity\CreateUser;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
abort_unless($app->environment('testing'), 403);
foreach (['chromium', 'webkit', 'recurring-chromium', 'recurring-webkit', 'modules-chromium', 'modules-webkit'] as $browser) {
    $app->make(CreateUser::class)->provision([
        'name' => 'Browser Owner', 'email' => $browser.'@example.test',
        'password' => 'demo-'.$browser.'-only', 'password_confirmation' => 'demo-'.$browser.'-only',
    ], true);
}
