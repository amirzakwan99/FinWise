<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Imports\CommitRows;
use App\Domain\Imports\Stage;
use App\Domain\Ledger\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class ImportsController extends ModuleController
{
    public function index(Request $request): \Inertia\Response
    {
        $ws = $request->attributes->get('personalWorkspace')->id;
        $request->validate(['batch' => 'sometimes|uuid', 'page' => 'sometimes|integer|min:1|max:10000']);
        $batches = DB::table('import_batches')->where('workspace_id', $ws)->orderByDesc('created_at')->limit(100)->get(['id', 'currency', 'created_at', 'account_id', 'category_id']);
        $batch = $request->query('batch') ?? $batches->first()?->id;
        $q = DB::table('import_rows')->where(['workspace_id' => $ws, 'batch_id' => $batch]);
        $counts = (clone $q)->selectRaw('status,count(*) n')->groupBy('status')->pluck('n', 'status');
        $rows = $q->orderBy('line')->selectRaw('id,line,status,issue,effective_date,amount_minor::text,note,entry_id')->simplePaginate(30)->appends(compact('batch'));
        $templates = DB::table('import_templates')->where('workspace_id', $ws)->orderBy('name')->get(['name', 'mapping']);

        return Inertia::render('imports', $this->context($request) + compact('batches', 'batch', 'rows', 'counts', 'templates') + [
            'accounts' => DB::table('accounts')->where('workspace_id', $ws)->whereNull('archived_at')->get(['id', 'name', 'currency']),
            'categories' => DB::table('categories')->where('workspace_id', $ws)->whereNull('archived_at')->get(['id', 'name'])]);
    }

    public function store(Request $request, Stage $stage): Response
    {
        $action = $request->validate(['action' => 'required|in:preview,commit,accept,retry,undo'])['action'];
        $d = $request->validate($action === 'preview' ? [
            'file' => 'required|file|extensions:csv,txt|max:900|mimetypes:text/plain,text/csv,application/csv,application/vnd.ms-excel',
            'account_id' => 'required|uuid', 'category_id' => 'required|uuid', 'format' => 'required|in:Y-m-d,d/m/Y,m/d/Y',
            'date' => 'required|string|max:100', 'amount' => 'required|string|max:100', 'currency' => 'required|string|max:100',
            'source' => 'nullable|string|max:100', 'note' => 'nullable|string|max:100', 'template' => 'nullable|string|max:80'] : ['id' => 'required|uuid']);
        $jobs = [];
        $response = $this->mutate($request, 'import.'.$action, function (User $actor, string $ws, string $key) use ($action, $d, $stage, &$jobs) {
            if ($action === 'preview') {
                $stage->parse($ws, $key, $d['file'], $d);

                return $key;
            }
            $id = $d['id'];
            $rows = DB::table('import_rows')->where('workspace_id', $ws);
            if ($action === 'commit') {
                DB::table('import_batches')->where(['id' => $id, 'workspace_id' => $ws])->firstOrFail();
                $rows->where('batch_id', $id)->where('status', 'ready');
            } else {
                $rows->where('id', $id);
                $row = $rows->firstOrFail();
                if ($action === 'undo') {
                    if ($row->status === 'undone') {
                        return $id;
                    }
                    abort_unless($row->status === 'posted', 409);
                    if (! DB::table('journal_entries')->where(['workspace_id' => $ws, 'reversal_of' => $row->entry_id, 'status' => 'posted'])->exists()) {
                        app(Post::class)->execute($actor, ['kind' => 'reversal', 'key' => $key, 'reversal_of' => $row->entry_id]);
                    }
                    $rows->update(['status' => 'undone', 'updated_at' => now()]);

                    return $id;
                }
                abort_unless($action === 'accept' ? $row->status === 'review' : in_array($row->status, ['failed', 'queued'], true), 409);
            }
            $jobs = array_chunk($rows->pluck('id')->all(), 50);
            $rows->update(['status' => 'queued', 'updated_at' => now()]);

            return $id;
        });
        foreach ($jobs as $ids) {
            CommitRows::dispatch($request->user()->id, $request->attributes->get('personalWorkspace')->id, $ids);
        }

        return $response;
    }
}
