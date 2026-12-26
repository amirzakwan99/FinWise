<?php

declare(strict_types=1);

namespace App\Support;

use App\Domain\Budgets\Limits;
use App\Http\Controllers\BudgetController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class Capabilities
{
    /** @return array<string,class-string> */
    public static function installed(): array
    {
        $ready = [];
        foreach (config('modules') as $key => [$enabled,$table,$controller]) {
            if (! $enabled) {
                continue;
            }
            try {
                if (class_exists($controller) && DB::selectOne('SELECT to_regclass(?) IS NOT NULL AS ready', ['public.'.$table])->ready) {
                    $ready[$key] = $controller;

                    continue;
                }
            } catch (Throwable) {
            }
            Log::warning("Module {$key} unavailable. Check image, database and migrations before enabling.");
        }

        return $ready;
    }

    public static function budgets(): bool
    {
        if (! config('features.budgets')) {
            return false;
        }
        try {
            if (
                class_exists(BudgetController::class)
                && class_exists(Limits::class)
                && DB::selectOne("SELECT to_regclass('public.budget_status') IS NOT NULL AS ready")->ready
            ) {
                return true;
            }
        } catch (Throwable) {
            // Dependency outages must not prevent health endpoints from booting.
        }
        Log::warning('Budgets unavailable. Check the application image, database and pending migrations before enabling FEATURE_BUDGETS_ENABLED.');

        return false;
    }
}
