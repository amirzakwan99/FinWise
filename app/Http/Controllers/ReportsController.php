<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Identity\Audit;
use App\Domain\Reports\ExportReport;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ReportsController extends ModuleController
{
    public function index(Request $request): \Inertia\Response
    {
        $ws = $request->attributes->get('personalWorkspace')->id;
        $accounts = DB::table('accounts')->where('workspace_id', $ws)->orderBy('name')->get(['name', 'id', 'currency']);
        $snapshots = Route::has('networth');
        $exports = DB::table('report_exports')->where(['workspace_id' => $ws, 'owner_id' => $request->user()->id])->where('expires_at', '>', now())->when(! $snapshots, fn ($q) => $q->where('kind', '<>', 'networth'))->orderByDesc('created_at')->limit(30)->get()->map(function ($r) {
            $r->summary = $r->summary ? json_decode($r->summary, true, flags: JSON_THROW_ON_ERROR) : null;

            return $r;
        });

        return Inertia::render('reports', $this->context($request) + compact('accounts', 'exports', 'snapshots'));
    }

    public function store(Request $request): Response
    {
        $d = $request->validate(['action' => 'required|in:export,retry', 'confirmed' => 'accepted', 'id' => 'required_if:action,retry|uuid', 'kind' => 'required_if:action,export|in:accounts,transactions,networth', 'format' => 'required_if:action,export|in:csv,xlsx,pdf', 'start_date' => 'required_if:action,export|date_format:Y-m-d', 'end_date' => 'required_if:action,export|date_format:Y-m-d|after_or_equal:start_date', 'account_id' => 'nullable|uuid']);

        return $this->mutate($request, 'report.'.$d['action'], function (User $user, string $ws, string $key) use ($d) {
            $scope = ['workspace_id' => $ws, 'owner_id' => $user->id];
            $q = DB::table('report_exports')->where($scope)->where('expires_at', '>', now());
            if ($d['action'] === 'retry') {
                $r = $q->where('id', $d['id'])->lockForUpdate()->firstOrFail();
                abort_if($r->status !== 'failed' || ($r->kind === 'networth' && ! Route::has('networth')), 409);
                $key = $r->id;
                $q->update(['status' => 'queued']);
            } else {
                abort_if($q->count() >= 30, 429);
                abort_if($d['kind'] === 'networth' && ($d['format'] === 'pdf' || ! Route::has('networth') || ! empty($d['account_id'])), 422);
                if (! empty($d['account_id'])) {
                    DB::table('accounts')->where(['workspace_id' => $ws, 'id' => $d['account_id']])->firstOrFail();
                }
                abort_unless((bool) DB::table('report_exports')->insertOrIgnore($scope + ['id' => $key, 'expires_at' => now()->addDay()] + array_intersect_key($d, array_flip(['kind', 'format', 'start_date', 'end_date', 'account_id']))), 409);
            }
            ExportReport::dispatch($key)->afterCommit();

            return $key;
        });
    }

    public function download(Request $request, string $id): StreamedResponse
    {
        $row = DB::table('report_exports')->where(['id' => $id, 'workspace_id' => $request->attributes->get('personalWorkspace')->id, 'owner_id' => $request->user()->id, 'status' => 'ready'])->where('expires_at', '>', now())->firstOrFail();
        abort_if($row->kind === 'networth' && ! Route::has('networth'), 404);
        $disk = Storage::disk('local');
        $path = ExportReport::path($row);
        abort_unless($disk->exists($path), 404);
        Audit::record($request->user(), 'report.download', subject: $row->id);

        return $disk->download($path, 'finwise-'.$row->kind.'.'.$row->format, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
