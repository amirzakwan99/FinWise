<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class ProtectLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->merge(['remember' => false]);
        if ($request->routeIs('two-factor.login.store')) {
            // Serialize all recovery attempts for the same user before Fortify reads the codes.
            return DB::transaction(function () use ($request, $next) {
                $session = $request->session();
                $user = User::lockForUpdate()->find($session->get('login.id'));
                abort_unless($user instanceof User && $user->hasEnabledTwoFactorAuthentication()
                && $session->get('login.until', 0) >= time()
                && $session->get('login.credential') === hash('sha256', $user->getAuthPassword()), 403);
                $response = $next($request);
                if ($request->user()) {
                    $session->forget('login');
                }

                return $response;
            });
        }
        $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        if ($request->routeIs('password.update')) {
            $request->validate(['token' => ['required', 'string', 'max:255']]);

            return DB::transaction(function () use ($request, $next) {
                DB::table('password_reset_tokens')->where('email', strtolower($request->string('email')->toString()))->lockForUpdate()->first();

                return $next($request);
            });
        }

        return $next($request);
    }
}
