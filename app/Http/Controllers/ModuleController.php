<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Identity\Audit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

abstract class ModuleController
{
    /** @return array<string,mixed> */
    protected function context(Request $request): array
    {
        $profile = DB::table('user_settings')->where('user_id', $request->user()->id)->firstOrFail();

        return ['lang' => $profile->locale, 'today' => now($profile->timezone)->toDateString(), 'currencies' => DB::table('currencies')->pluck('exponent', 'code')];
    }

    /** @param callable(User,string,string):string $operation */
    protected function mutate(Request $request, string $action, callable $operation): Response
    {
        $key = $request->header('Idempotency-Key');
        abort_unless(is_string($key) && Str::isUuid($key), 422);
        $ws = $request->attributes->get('personalWorkspace')->id;
        DB::transaction(function () use ($request, $ws, $key, $action, $operation) {
            DB::table('workspaces')->where('id', $ws)->lockForUpdate()->firstOrFail();
            $id = $operation($request->user(), $ws, $key);
            Audit::record($request->user(), $action, subject: $id);
        }, 3);

        return response()->noContent();
    }
}
