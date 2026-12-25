<?php

use App\Http\ReadinessController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('welcome', [
    'locale' => app()->getLocale(),
]))->name('home');

foreach (['health', 'ready'] as $path) {
    Route::get($path, ReadinessController::class)->withoutMiddleware('web');
}
