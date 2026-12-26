<?php

use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\ProtectLogin;
use App\Http\Middleware\ResolveWorkspace;
use App\Http\ReadinessController;
use App\Support\Capabilities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\EmailVerificationNotificationController;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\VerifyEmailController;

Route::get('/', fn () => Inertia::render('welcome', [
    'locale' => app()->getLocale(), 'signedIn' => auth()->check(),
]))->name('home');

foreach (['health', 'ready'] as $path) {
    Route::get($path, ReadinessController::class)->withoutMiddleware('web');
}

Route::middleware('guest')->group(function () {
    Route::get('login', fn () => Inertia::render('identity', [
        'screen' => 'login', 'registration' => Features::enabled(Features::registration()),
    ]))->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware(['throttle:login', ProtectLogin::class])->name('login.store');
    if (Features::enabled(Features::registration())) {
        Route::get('register', fn () => Inertia::render('identity', ['screen' => 'register']))->name('register');
        Route::post('register', [RegisteredUserController::class, 'store'])->middleware(['throttle:5,1,signup', ProtectLogin::class])->name('register.store');
    }
    Route::get('forgot-password', fn () => Inertia::render('identity', ['screen' => 'forgot']))->name('password.request');
    Route::post('forgot-password', [SecurityController::class, 'forgot'])->middleware(['throttle:5,1,forgot', ProtectLogin::class])->name('password.email');
    Route::get('reset-password/{token}', fn () => Inertia::render('identity', ['screen' => 'reset']))->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->middleware(['throttle:5,1,reset', ProtectLogin::class])->name('password.update');
    Route::get('two-factor-challenge', fn (Request $request) => $request->session()->has('login.id') ? Inertia::render('identity', ['screen' => 'challenge']) : redirect('/login'))->name('two-factor.login');
    Route::post('two-factor-challenge', [TwoFactorAuthenticatedSessionController::class, 'store'])->middleware(['throttle:challenge', ProtectLogin::class])->name('two-factor.login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('email/verify', fn (Request $request) => $request->user()->hasVerifiedEmail() ? redirect('/workspace') : Inertia::render('identity', ['screen' => 'verify']))->name('verification.notice');
    Route::get('email/verify/{id}/{hash}', VerifyEmailController::class)->middleware(['signed:relative', 'throttle:6,1'])->name('verification.verify');
    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])->middleware('throttle:6,1')->name('verification.send');

    Route::middleware(['verified', ResolveWorkspace::class])->group(function () {
        foreach (Capabilities::installed() as $key => $controller) {
            if ($key === 'reports') {
                Route::get('reports/{id}', [$controller, 'download'])->whereUuid('id')->middleware('throttle:30,1,downloads');
            }
            Route::get($key, [$controller, 'index'])->name($key);
            Route::post($key, [$controller, 'store'])->middleware('throttle:30,1,'.$key);
        }
        if (Capabilities::budgets()) {
            Route::get('budgets', [BudgetController::class, 'index'])->name('budgets');
            Route::post('budgets', [BudgetController::class, 'store'])->middleware('throttle:30,1,budgets');
        }
        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::get('transactions/{entry?}', [JournalController::class, 'index'])->whereUuid('entry');
        Route::post('transactions', [JournalController::class, 'store'])->middleware('throttle:60,1');
        Route::get('receipts/{id}', [JournalController::class, 'download'])->whereUuid('id');
        Route::group(['where' => ['collection' => 'accounts|categories|tags']], function () {
            Route::get('{collection}', [CatalogController::class, 'index']);
            Route::post('{collection}', [CatalogController::class, 'write']);
            Route::match(['PUT', 'DELETE'], '{collection}/{id}', [CatalogController::class, 'write'])->whereUuid('id');
        });
        Route::get('workspace/{workspace?}', [WorkspaceController::class, 'show'])->whereUuid('workspace')->name('workspace');
        Route::put('workspace/{workspace}', [WorkspaceController::class, 'update'])->whereUuid('workspace')->middleware('throttle:10,1');
        Route::put('user/password', [SecurityController::class, 'password'])->middleware('throttle:6,1');
        Route::delete('user/sessions', [SecurityController::class, 'revoke'])->middleware('throttle:6,1');
        Route::post('user/two-factor/{operation}', [SecurityController::class, 'factor'])->whereIn('operation', ['enable', 'confirm', 'disable', 'regenerate'])->middleware('throttle:10,1');
    });
});
