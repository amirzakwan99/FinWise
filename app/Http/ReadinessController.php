<?php

namespace App\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

final class ReadinessController
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('select 1');
            $ready = (string) Redis::connection()->ping() === 'PONG';
        } catch (Throwable) {
            $ready = false;
        }

        return response()->json(['ready' => $ready], $ready ? 200 : 503, [
            'Cache-Control' => 'no-store',
        ]);
    }
}
