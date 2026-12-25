<?php

namespace App\Providers;

use App\Domain\Identity\Audit;
use App\Domain\Identity\CreateUser;
use App\Domain\Identity\Passwords;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::ignoreRoutes();
    }

    public function boot(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
            config(['session.secure' => true, 'app.debug' => false]);
        }

        // Always send links to the configured origin. The private TLS proxy may
        // forward over HTTP, so authenticate the verification path and query.
        VerifyEmail::createUrlUsing(fn (User $user) => rtrim(config('app.url'), '/').URL::temporarySignedRoute(
            'verification.verify', now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())], false,
        ));
        ResetPassword::createUrlUsing(fn (User $user, string $token) => rtrim(config('app.url'), '/').route(
            'password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false,
        ));

        Fortify::createUsersUsing(CreateUser::class);
        Fortify::resetUserPasswordsUsing(Passwords::class);

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(30)->by('ip:'.$request->ip()),
            Limit::perMinute(5)->by(hash('sha256', strtolower($request->string('email')->toString()).'|'.$request->ip())),
        ]);
        RateLimiter::for('challenge', fn (Request $request) => Limit::perMinute(5)->by($request->session()->get('login.id') ?? $request->ip()));

        Event::listen(TwoFactorAuthenticationChallenged::class, function (TwoFactorAuthenticationChallenged $event) {
            session()->regenerate(true);
            session()->put(['login.until' => time() + 300, 'login.credential' => hash('sha256', $event->user->getAuthPassword())]);
        });

        foreach ([Login::class => 'login', Logout::class => 'logout', Verified::class => 'email.verified'] as $event => $action) {
            Event::listen($event, function (Login|Logout|Verified $event) use ($action) {
                if ($event->user instanceof User) {
                    Audit::record($event->user, $action);
                }
            });
        }
    }
}
