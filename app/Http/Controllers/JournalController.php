<?php

namespace App\Http\Controllers;

use App\Domain\Ledger\Post;
use App\Domain\Ledger\Reports;
use App\Http\Requests\PostRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class JournalController
{
    public function store(PostRequest $request, Post $post): JsonResponse
    {
        return response()->json(['id' => $post->execute($request->user(), $request->validated())]);
    }

    public function index(Request $request, ?string $entry = null): Response
    {
        $filters = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d', 'account' => 'nullable|uuid', 'page' => 'integer|min:1|max:100000']);
        $ws = $request->attributes->get('personalWorkspace')->id;
        $settings = DB::table('user_settings')->where('user_id', $request->user()->id)->firstOrFail();
        $query = Reports::activity($ws);
        $detail = null;
        if ($entry) {
            $detail = ['item' => (clone $query)->where('j.id', $entry)->firstOrFail(),
                'lines' => DB::table('postings')->where(['workspace_id' => $ws, 'entry_id' => $entry])->selectRaw('account_id,category_id,nature,signed_minor::text as minor')->get(),
                'tags' => DB::table('transaction_tags')->where(['workspace_id' => $ws, 'entry_id' => $entry])->pluck('tag_id'),
                'receipt' => DB::table('attachments')->where(['workspace_id' => $ws, 'entry_id' => $entry])->value('id')];
        }
        if ($from = $filters['from'] ?? null) {
            $query->where('j.effective_date', '>=', $from);
        }
        if ($to = $filters['to'] ?? null) {
            $query->where('j.effective_date', '<=', $to);
        }
        if ($account = $filters['account'] ?? null) {
            $query->whereIn('j.id', DB::table('postings')->where(['workspace_id' => $ws, 'account_id' => $account])->select('entry_id'));
        }

        return Inertia::render('journal', [
            'lang' => $settings->locale, 'today' => now($settings->timezone)->toDateString(), 'filters' => $filters, 'detail' => $detail,
            'items' => $query->simplePaginate(15)->appends($filters),
            'accounts' => DB::table('accounts')->where('workspace_id', $ws)->orderBy('position')->orderBy('name')->get(['id', 'name', 'currency', 'archived_at']),
            'categories' => DB::table('categories')->where('workspace_id', $ws)->orderBy('name')->get(['id', 'name', 'archived_at']),
            'tags' => DB::table('tags')->where('workspace_id', $ws)->orderBy('name')->get(['id', 'name', 'archived_at']),
            'currencies' => DB::table('currencies')->pluck('exponent', 'code')]);
    }

    public function download(Request $request, string $id): \Illuminate\Http\Response
    {
        $file = DB::table('attachments')->where(['workspace_id' => $request->attributes->get('personalWorkspace')->id, 'id' => $id])->firstOrFail();

        return response(base64_decode($file->content), 200, ['Content-Type' => $file->mime, 'Content-Disposition' => 'attachment; filename="receipt.'.($file->mime === 'image/png' ? 'png' : 'jpg').'"', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
