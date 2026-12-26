<?php

use App\Domain\Networth\Snapshots;
use App\Domain\Recurring\Schedules;
use App\Domain\Reports\ExportReport;
use App\Http\Middleware\HandleInertiaRequests;
use App\Support\Capabilities;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->redirectUsersTo('/workspace');
        $middleware->trustHosts(subdomains: false);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule) {
        if (isset(Capabilities::installed()['reports'])) {
            $schedule->call(fn () => ExportReport::purge())->name('reports:purge')->everyFifteenMinutes()->withoutOverlapping(10);
        }
        if (isset(Capabilities::installed()['networth'])) {
            $schedule->call(fn () => app(Snapshots::class)->daily())->name('networth:daily')->hourly()->withoutOverlapping(30);
        }
        if (isset(Capabilities::installed()['recurring'])) {
            $schedule->call(fn () => app(Schedules::class)->catchUp())->name('recurring:catch-up')->everyMinute()->withoutOverlapping(10);
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // SQL exceptions include bindings, which may contain notes or attachment bytes.
        $exceptions->report(function (QueryException $error) {
            Log::error('Database operation failed', ['sqlstate' => $error->getCode()]);

            return false;
        });
        $exceptions->dontFlash(['code', 'recovery_code', 'token']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
