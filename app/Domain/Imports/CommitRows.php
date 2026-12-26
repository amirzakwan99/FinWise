<?php

declare(strict_types=1);

namespace App\Domain\Imports;

use App\Domain\Ledger\Money;
use App\Domain\Ledger\Post;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class CommitRows implements ShouldQueue
{
    use Queueable;

    /** @param list<string> $ids */
    public function __construct(private string $owner, private string $workspace, private array $ids) {}

    public function handle(Post $ledger): void
    {
        if (! Route::has('imports')) {
            return;
        }
        $user = User::where('id', $this->owner)->firstOrFail();
        $workspace = $user->personalWorkspace();
        abort_unless($workspace->id === $this->workspace && $user->hasVerifiedEmail(), 403);
        Gate::forUser($user)->authorize('update', $workspace);
        foreach ($this->ids as $id) {
            DB::transaction(function () use ($user, $id, $ledger) {
                DB::table('workspaces')->where('id', $this->workspace)->lockForUpdate()->firstOrFail();
                $q = DB::table('import_rows')->where(['workspace_id' => $this->workspace, 'id' => $id, 'status' => 'queued']);
                $r = $q->lockForUpdate()->first();
                if (! $r) {
                    return;
                }
                $b = DB::table('import_batches')->where(['workspace_id' => $this->workspace, 'id' => $r->batch_id])->firstOrFail();
                $amount = Money::decimal((int) abs((int) $r->amount_minor), DB::table('currencies')->where('code', $b->currency)->value('exponent'));
                try {
                    $entry = $ledger->execute($user, ['key' => $id, 'kind' => $r->amount_minor < 0 ? 'expense' : 'income', 'amount' => $amount, 'effective_date' => $r->effective_date, 'note' => $r->note, 'account_id' => $b->account_id, 'currency' => $b->currency, 'splits' => [['amount' => $amount, 'category_id' => $b->category_id]]]);
                    $q->update(['status' => 'posted', 'entry_id' => $entry, 'issue' => null, 'updated_at' => now()]);
                } catch (ValidationException|HttpException) {
                    $q->update(['status' => 'failed', 'issue' => 'posting', 'updated_at' => now()]);
                }
            });
        }
    }
}
