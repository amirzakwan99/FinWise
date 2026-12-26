<?php

namespace App\Http\Controllers;

use App\Domain\Dashboard\Overview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController
{
    public function __invoke(Request $request, Overview $overview): Response
    {
        $settings = DB::table('user_settings')->where('user_id', $request->user()->id)->firstOrFail();
        $now = now($settings->timezone);
        $dates = $request->validate(['from' => 'required_with:to|date_format:Y-m-d', 'to' => 'required_with:from|date_format:Y-m-d|after_or_equal:from', 'page' => 'integer|min:1|max:100000']);
        $from = $dates['from'] ?? $now->copy()->startOfMonth()->toDateString();
        $to = $dates['to'] ?? $now->copy()->endOfMonth()->toDateString();
        $ws = $request->attributes->get('personalWorkspace');
        $data = DB::transaction(function () use ($overview, $ws, $from, $to) {
            if (DB::transactionLevel() === 1) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
            }

            return $overview->read($ws->id, $from, $to);
        });

        if (Route::has('savings')) {
            $data['goalCount'] = DB::table('savings_goals')->where('workspace_id', $ws->id)->whereNull('archived_at')->count();
        }

        return Inertia::render('dashboard', $data + ['lang' => $settings->locale, 'workspace' => $ws->name]);
    }
}
