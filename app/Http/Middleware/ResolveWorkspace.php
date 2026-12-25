<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

final class ResolveWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        $workspace = $request->user()->personalWorkspace();
        abort_if($request->route('workspace') !== null && $request->route('workspace') !== $workspace->id, 404);
        Gate::authorize($request->isMethod('GET') ? 'view' : 'update', $workspace);
        $request->attributes->set('personalWorkspace', $workspace);

        return $next($request);
    }
}
