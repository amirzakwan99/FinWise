<?php

declare(strict_types=1);

namespace App\Domain\Recurring;

use App\Domain\Identity\Audit;
use App\Domain\Ledger\Money;
use App\Domain\Ledger\Post;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class Schedules
{
    public static function advance(string $anchor, string $date, string $frequency): string
    {
        $d = CarbonImmutable::parse($date);
        $a = CarbonImmutable::parse($anchor);
        $next = match ($frequency) {
            'daily' => $d->addDay(),'weekly' => $d->addWeek(),
            'monthly' => $d->startOfMonth()->addMonth(),
            'yearly' => $d->startOfYear()->addYear()->month($a->month),
            default => throw new \InvalidArgumentException('Unknown frequency'),
        };
        if (in_array($frequency, ['monthly', 'yearly'], true)) {
            $next = $next->day(min($a->day, $next->daysInMonth));
        }

        return $next->toDateString();
    }

    public static function today(User $actor): string
    {
        return now(DB::table('user_settings')->where('user_id', $actor->id)->value('timezone'))->toDateString();
    }

    /** @param array<string,mixed> $data */
    public function change(User $actor, array $data): void
    {
        DB::transaction(function () use ($actor, $data) {
            $ws = $actor->personalWorkspace()->id;
            DB::table('workspaces')->where('id', $ws)->lockForUpdate()->firstOrFail();
            $action = $data['action'];
            if (in_array($action, ['confirm', 'skip'], true)) {
                $this->resolve($actor, $ws, $data['id'], $action);

                return;
            }
            $q = DB::table('recurring_transactions')->where('workspace_id', $ws);
            $row = $action === 'create' ? null : $q->where('id', $data['id'])->lockForUpdate()->firstOrFail();
            $id = $row->id ?? (string) Str::uuid();
            if (in_array($action, ['pause', 'resume'], true)) {
                $q->update(['paused' => $action === 'pause', 'updated_at' => now()]);
            } else {
                if ($row && ($data['anchor'] <= self::today($actor) || $row->next_date <= self::today($actor))) {
                    abort(409);
                }
                foreach (['accounts' => 'account_id', 'categories' => 'category_id'] as $table => $field) {
                    $item = DB::table($table)->where(['workspace_id' => $ws, 'id' => $data[$field]])->whereNull('archived_at')->firstOrFail();
                    if ($table === 'accounts' && $item->currency !== $data['currency']) {
                        abort(422);
                    }
                }
                $fields = array_intersect_key($data, array_flip(['kind', 'anchor', 'frequency', 'name', 'account_id', 'category_id', 'currency'])) + [
                    'amount_minor' => Money::minor($data['amount'], DB::table('currencies')->where('code', $data['currency'])->value('exponent')),
                    'automatic' => (bool) ($data['automatic'] ?? false), 'next_date' => $data['anchor'], 'updated_at' => now()];
                if ($row) {
                    $q->update($fields);
                } else {
                    $q->insert($fields + ['workspace_id' => $ws, 'id' => $id]);
                }
            }
            Audit::record($actor, 'recurring.'.$action, subject: $id);
        });
    }

    public function catchUp(): void
    {
        $due = DB::table('recurring_transactions as r')->join('workspaces as w', 'w.id', '=', 'r.workspace_id')->join('user_settings as s', 'w.owner_id', '=', 's.user_id')
            ->where('r.paused', false)->whereRaw('r.next_date <= (CURRENT_TIMESTAMP AT TIME ZONE s.timezone)::date')
            ->orderBy('r.next_date')->orderBy('r.id')->limit(20)->get(['r.workspace_id', 'r.id', 'w.owner_id']);
        foreach ($due as $candidate) {
            $actor = User::where('id', $candidate->owner_id)->firstOrFail();
            DB::transaction(function () use ($candidate, $actor) {
                $ws = $candidate->workspace_id;
                DB::table('workspaces')->where('id', $ws)->lockForUpdate()->firstOrFail();
                if (! $actor->hasVerifiedEmail() || ! Gate::forUser($actor)->allows('update', $actor->personalWorkspace())) {
                    return;
                }
                $q = DB::table('recurring_transactions')->where(['workspace_id' => $ws, 'id' => $candidate->id, 'paused' => false]);
                $r = $q->lockForUpdate()->first();
                if (! $r) {
                    return;
                }
                $today = self::today($actor);
                $digits = DB::table('currencies')->where('code', $r->currency)->value('exponent');
                for ($i = 0; $i < 5 && $r->next_date <= $today; $i++) {
                    $id = (string) Str::uuid();
                    $payload = ['name' => $r->name, 'amount' => Money::decimal($r->amount_minor, $digits), 'currency' => $r->currency, 'kind' => $r->kind, 'account_id' => $r->account_id, 'category_id' => $r->category_id];
                    DB::table('recurring_occurrences')->insert(['workspace_id' => $ws, 'schedule_id' => $r->id, 'id' => $id, 'scheduled_date' => $r->next_date, 'payload' => json_encode($payload, JSON_THROW_ON_ERROR)]);
                    if ($r->automatic) {
                        $this->resolve($actor, $ws, $id, 'confirm');
                    }
                    $r->next_date = self::advance($r->anchor, $r->next_date, $r->frequency);
                }
                $q->update(['next_date' => $r->next_date]);
            }, 3);
        }
    }

    private function resolve(User $actor, string $ws, string $id, string $action): void
    {
        $q = DB::table('recurring_occurrences')->where(['workspace_id' => $ws, 'id' => $id]);
        $row = $q->lockForUpdate()->firstOrFail();
        if (in_array($row->status, ['posted', 'skipped'], true)) {
            return;
        }
        $entry = null;
        $status = 'skipped';
        if ($action === 'confirm') {
            abort_if(DB::table('recurring_transactions')->where(['workspace_id' => $ws, 'id' => $row->schedule_id])->value('paused'), 409);
            $p = json_decode($row->payload, true, flags: JSON_THROW_ON_ERROR);
            try {
                $entry = app(Post::class)->execute($actor, ['kind' => $p['kind'], 'account_id' => $p['account_id'], 'currency' => $p['currency'], 'amount' => $p['amount'], 'note' => $p['name'], 'effective_date' => $row->scheduled_date, 'key' => $id, 'splits' => [['category_id' => $p['category_id'], 'amount' => $p['amount']]]]);
                $status = 'posted';
            } catch (ValidationException|HttpException) {
                $status = 'failed';
            }
        }
        $q->update(['entry_id' => $entry, 'status' => $status, 'updated_at' => now()]);
        Audit::record($actor, 'recurring.'.$status, subject: $id);
    }
}
