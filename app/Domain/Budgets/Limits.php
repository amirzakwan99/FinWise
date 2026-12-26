<?php

declare(strict_types=1);

namespace App\Domain\Budgets;

use App\Domain\Identity\Audit;
use App\Domain\Ledger\Money;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Limits
{
    /** @param array<string,mixed> $input */
    public function save(User $actor, string $workspace, array $input): string
    {
        $period = CarbonImmutable::parse($input['month'].'-01');
        $currency = $input['currency'];
        $category = $input['category_id'];
        $amount = Money::minor($input['amount'], DB::table('currencies')->where('code', $currency)->value('exponent'));

        return DB::transaction(function () use ($actor, $workspace, $input, $period, $currency, $category, $amount) {
            // Same lock order as catalog edits and ledger postings, including backdated refunds.
            DB::table('workspaces')->where('id', $workspace)->lockForUpdate()->firstOrFail();
            if (! DB::table('categories')->where(['workspace_id' => $workspace, 'id' => $category])->whereNull('archived_at')->exists()) {
                throw ValidationException::withMessages(['category_id' => 'invalid']);
            }
            $scope = ['workspace_id' => $workspace, 'currency' => $currency, 'period' => $period->toDateString()];
            $budget = DB::table('budgets')->where($scope)->value('id');
            if (! $budget) {
                $budget = (string) Str::uuid();
                DB::table('budgets')->insert($scope + ['id' => $budget]);
            }
            $key = ['workspace_id' => $workspace, 'budget_id' => $budget, 'category_id' => $category];
            $limits = DB::table('budget_categories')->where($key);
            $current = $limits->first();
            abort_if((int) $input['revision'] !== ($current->revision ?? 0), 409);
            $changes = ['limit_minor' => $amount, 'updated_at' => now()];
            if ($input['carry'] === 'refresh') {
                $previous = DB::table('budget_status')->where(['workspace_id' => $workspace, 'currency' => $currency, 'category_id' => $category, 'period' => $period->subMonth()->toDateString()])
                    ->selectRaw('greatest(0,least(available_minor,remaining_minor)) as unused')->first();
                $unused = $previous->unused ?? '0';
                if (strlen((string) $unused) > 18) {
                    throw ValidationException::withMessages(['carry' => 'overflow']);
                }
                $changes += ['snapshot_at' => now(), 'carry_minor' => (int) $unused];
            } elseif ($input['carry'] === 'off') {
                $changes += ['snapshot_at' => null, 'carry_minor' => 0];
            }
            $id = $current->id ?? (string) Str::uuid();
            if ($current) {
                $limits->update($changes + ['revision' => $current->revision + 1]);
            } else {
                DB::table('budget_categories')->insert($changes + $key + ['id' => $id]);
            }
            Audit::record($actor, 'budget.'.$input['carry'], subject: $id);

            return $id;
        });
    }
}
