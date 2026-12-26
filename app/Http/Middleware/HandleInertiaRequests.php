<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** @return array<string,mixed> */
    public function share(Request $request): array
    {
        return parent::share($request) + ['modules' => array_values(array_filter(array_keys(config('modules')), fn ($key) => Route::has((string) $key))), 'budgetsEnabled' => Route::has('budgets')];
    }
}
