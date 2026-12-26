<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Identity\Audit;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Catalog
{
    /** @param array<string,mixed> $fields */
    public function save(User $user, string $workspace, CollectionType $collection, ?string $id, array $fields, bool $archive): string
    {
        return DB::transaction(function () use ($user, $workspace, $collection, $id, $fields, $archive) {
            DB::table('workspaces')->where('id', $workspace)->lockForUpdate()->firstOrFail();
            $table = $collection->value;
            $records = DB::table($table)->where('workspace_id', $workspace);
            $existing = $id ? (clone $records)->where('id', $id)->lockForUpdate()->firstOrFail() : null;
            abort_if($existing?->archived_at !== null, 409);
            if ($existing && ! $archive && $collection === CollectionType::Accounts && ($fields['currency'] !== $existing->currency || ($fields['kind'] === 'liability') !== ($existing->nature === 'liability')) && DB::table('ledger_accounts')->where(['workspace_id' => $workspace, 'account_id' => $id])->exists()) {
                abort(409);
            }
            if ($archive) {
                $fields = ['archived_at' => now()];
            } else {
                if ((clone $records)->where('name', $fields['name'])->when($id, fn ($q) => $q->where('id', '<>', $id))->exists()) {
                    throw ValidationException::withMessages(['name' => 'duplicate']);
                }
                $parent = $fields['parent_id'] ?? null;
                $seen = [];
                while ($parent) {
                    $node = (clone $records)->where('id', $parent)->first();
                    if (! $node || $node->id === $id || isset($seen[$node->id]) || ($node->archived_at && $node->id !== $existing?->parent_id)) {
                        throw ValidationException::withMessages(['parent_id' => 'invalid']);
                    }
                    $seen[$node->id] = true;
                    $parent = $node->parent_id;
                }
            }
            if ($id) {
                try {
                    $records->where('id', $id)->update($fields + ['updated_at' => now()]);
                } catch (QueryException $error) {
                    if ($error->getCode() === '23503') {
                        abort(409);
                    }
                    throw $error;
                }
            } else {
                $id = (string) Str::uuid();
                DB::table($table)->insert($fields + ['id' => $id, 'workspace_id' => $workspace]);
            }
            Audit::record($user, $table.'.'.($archive ? 'archived' : ($existing ? 'updated' : 'created')), subject: $id);

            return $id;
        });
    }
}
