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
        return parent::share($request) + ['budgetsEnabled' => Route::has('budgets')];
    }
}
