<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

final class CalendarController extends ModuleController
{
    public function index(Request $request): \Inertia\Response
    {
        $ws = $request->attributes->get('personalWorkspace')->id;
        $context = $this->context($request);
        $zone = DB::table('user_settings')->where('user_id', $request->user()->id)->value('timezone');
        $d = $request->validate(['month' => 'sometimes|date_format:Y-m|after:1900-01|before:9900-01']);
        $month = $d['month'] ?? substr($context['today'], 0, 7);
        $start = CarbonImmutable::parse($month.'-01', $zone);
        $end = $start->addMonth();
        $range = [$start->toDateString(), $end->subDay()->toDateString()];
        $events = DB::table('calendar_events')->where('workspace_id', $ws)
            ->whereRaw('((instant is null and day between ? and ?) or (instant>=? and instant<?))', [...$range, $start->utc(), $end->utc()])
            ->selectRaw("'manual' as source,id,name,zone,day as original,to_char(local_time,'HH24:MI') as local,coalesce((instant at time zone ?)::date,day) as day,to_char(instant at time zone ?,'HH24:MI') as clock,to_char(instant at time zone 'UTC','YYYYMMDD\"T\"HH24MISS\"Z\"') as utc", [$zone, $zone])->orderBy('day')->orderBy('id')->limit(501)->get()->all();
        $providers = ['manual'];
        if (Route::has('commitments')) {
            $providers[] = 'commitments';
            $bills = DB::table('commitment_status')->where('workspace_id', $ws)->whereNull('canceled_at')->where('remaining', '>', 0)->whereBetween('due_date', $range)->selectRaw("'commitments' as source,id,name,due_date as day")->orderBy('day')->orderBy('id')->limit(501)->get();
            array_push($events, ...$bills);
        }
        if (Route::has('debts')) {
            $providers[] = 'debts';
            $loans = DB::table('loan_installments as x')->join('loans as l', 'l.id', '=', 'x.loan_id')->join('accounts as a', 'a.id', '=', 'l.account_id')->where('x.workspace_id', $ws)->whereBetween('due_date', $range)->selectRaw("'debts' as source,x.id,a.name,due_date as day")->orderBy('day')->orderBy('x.id')->limit(501)->get();
            array_push($events, ...$loans);
        }
        if (Route::has('recurring')) {
            $providers[] = 'recurring';
            // Include generated pending items and project only the visible month.
            $recurring = DB::select(<<<'SQL'
WITH dates AS (SELECT generate_series(?::date,?::date,interval '1 day')::date AS d)
SELECT 'recurring' AS source,r.id::text||'-'||d::text AS id,r.name,d AS day
FROM recurring_transactions r CROSS JOIN dates
LEFT JOIN recurring_occurrences o ON o.workspace_id=r.workspace_id AND o.schedule_id=r.id AND o.scheduled_date=d
WHERE r.workspace_id=? AND NOT r.paused AND (o.status IN ('pending','failed') OR (o.id IS NULL AND d>=r.next_date AND
CASE r.frequency WHEN 'daily' THEN true WHEN 'weekly' THEN (d-r.next_date)%7=0
ELSE (r.frequency='monthly' OR extract(month from d)=extract(month from r.anchor)) AND
extract(day from d)=least(extract(day from r.anchor),extract(day from date_trunc('month',d)+interval '1 month - 1 day')) END))
ORDER BY d,r.id LIMIT 501
SQL, [...$range, $ws]);
            array_push($events, ...$recurring);
        }
        $rows = collect($events)->unique(fn ($e) => $e->source.':'.$e->id)->sortBy(fn ($e) => $e->day.($e->clock ?? '').$e->id)->values();
        $limited = $rows->count() > 500;
        $events = $rows->take(500)->all();

        return Inertia::render('calendar', $context + compact('zone', 'month', 'events', 'providers', 'limited'));
    }

    public function store(Request $request): Response
    {
        $d = $request->validate(['action' => 'required|in:create,edit', 'id' => 'required_if:action,edit|uuid', 'name' => ['required', 'string', 'max:100', 'not_regex:/[\x00-\x1F\x7F]/'], 'day' => 'required|date_format:Y-m-d|after:1900-01-31|before:9900-01-01', 'local' => 'nullable|date_format:H:i', 'zone' => 'required|timezone']);

        return $this->mutate($request, 'calendar.'.$d['action'], function (User $user, string $ws, string $key) use ($d) {
            $time = null;
            if (! empty($d['local'])) {
                $raw = $d['day'].' '.$d['local'];
                $time = CarbonImmutable::parse($raw, $d['zone']);
                abort_if($time->format('Y-m-d H:i') !== $raw, 422);
            }
            $row = ['name' => $d['name'], 'zone' => $d['zone'], 'day' => $d['day'], 'local_time' => $d['local'] ?? null, 'instant' => $time?->utc()];
            if ($d['action'] === 'edit') {
                abort_unless((bool) DB::table('calendar_events')->where(['workspace_id' => $ws, 'id' => $d['id']])->update($row), 404);

                return $d['id'];
            }
            abort_unless((bool) DB::table('calendar_events')->insertOrIgnore($row + ['workspace_id' => $ws, 'id' => $key]), 409);

            return $key;
        });
    }
}
