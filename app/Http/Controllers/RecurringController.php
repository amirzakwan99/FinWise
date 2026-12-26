<?php

namespace App\Http\Controllers;

use App\Domain\Recurring\Schedules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class RecurringController
{
    public function index(Request $request): Response
    {
        $actor = $request->user();
        $ws = $request->attributes->get('personalWorkspace')->id;
        $templates = DB::table('recurring_transactions')->where('workspace_id', $ws)->selectRaw('id,name,anchor,next_date,frequency,kind,account_id,category_id,currency,automatic,paused,amount_minor::text')->orderBy('name')->get();
        foreach ($templates as $t) {
            $next = Schedules::advance($t->anchor, $t->next_date, $t->frequency);
            $t->preview = [$t->next_date, $next, Schedules::advance($t->anchor, $next, $t->frequency)];
        }
        $items = DB::table('recurring_occurrences')->where('workspace_id', $ws)->orderByRaw("CASE WHEN status IN ('pending','failed') THEN 0 ELSE 1 END")->orderByDesc('scheduled_date')->orderBy('id')->selectRaw("id,schedule_id,scheduled_date,status,entry_id,payload->>'name' as name,payload->>'amount' as amount,payload->>'currency' as currency,payload->>'kind' as kind")->simplePaginate(25);

        return Inertia::render('recurring', compact('templates', 'items') + [
            'lang' => DB::table('user_settings')->where('user_id', $actor->id)->value('locale'),
            'today' => Schedules::today($actor),
            'accounts' => DB::table('accounts')->where('workspace_id', $ws)->whereNull('archived_at')->orderBy('name')->get(['id', 'name', 'currency']),
            'categories' => DB::table('categories')->where('workspace_id', $ws)->whereNull('archived_at')->orderBy('name')->get(['id', 'name']),
            'currencies' => DB::table('currencies')->pluck('exponent', 'code')]);
    }

    public function store(Request $request, Schedules $schedules): \Illuminate\Http\Response
    {
        $rules = ['action' => 'required|in:create,edit,pause,resume,confirm,skip', 'id' => 'required_unless:action,create|uuid'];
        if (in_array($request->input('action'), ['create', 'edit'], true)) {
            $rules += ['name' => 'required|string|max:80', 'frequency' => 'required|in:daily,weekly,monthly,yearly', 'anchor' => 'required|date_format:Y-m-d|after:1900-01-01|before:9999-01-01', 'account_id' => 'required|uuid', 'category_id' => 'required|uuid', 'kind' => 'required|in:income,expense', 'amount' => 'required|string|max:24', 'currency' => 'required|string|exists:currencies,code', 'automatic' => 'sometimes|boolean'];
        }
        $schedules->change($request->user(), $request->validate($rules));

        return response()->noContent();
    }
}
