<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class ExportReport implements ShouldQueue
{
    use Queueable;

    public function __construct(private string $id) {}

    public static function path(\stdClass $report): string
    {
        return 'reports/'.$report->id.'.'.$report->format;
    }

    public function handle(ReportWriter $writer): void
    {
        if (! Route::has('reports')) {
            return;
        }
        DB::transaction(function () use ($writer) {
            $r = DB::table('report_exports')->where(['id' => $this->id, 'status' => 'queued'])->where('expires_at', '>', now())->lockForUpdate()->first();
            if (! $r) {
                return;
            }
            $user = User::where('id', $r->owner_id)->firstOrFail();
            $workspace = $user->personalWorkspace();
            abort_unless($user->hasVerifiedEmail() && $workspace->id === $r->workspace_id, 403);
            Gate::forUser($user)->authorize('view', $workspace);
            abort_if($r->kind === 'networth' && ! Route::has('networth'), 403);
            $disk = Storage::disk('local');
            $path = self::path($r);
            $disk->makeDirectory('reports');
            try {
                $summary = $writer->write($r, $disk->path($path.'.part'));
                if (! $disk->move($path.'.part', $path)) {
                    throw new RuntimeException('Export unavailable');
                }
                DB::table('report_exports')->where('id', $this->id)->update(['status' => 'ready', 'summary' => json_encode($summary, JSON_THROW_ON_ERROR)]);
            } finally {
                $disk->delete($path.'.part');
            }
        });
    }

    public function failed(?Throwable $error): void
    {
        DB::table('report_exports')->where(['id' => $this->id, 'status' => 'queued'])->update(['status' => 'failed']);
    }

    public static function purge(): void
    {
        DB::transaction(function () {
            $expired = DB::table('report_exports')->where('expires_at', '<=', now())->orderBy('expires_at')->limit(100)->lock('for update skip locked')->get();
            $disk = Storage::disk('local');
            foreach ($expired as $r) {
                $path = self::path($r);
                if ($disk->delete([$path, $path.'.part'])) {
                    DB::table('report_exports')->where('id', $r->id)->delete();
                }
            }
        });
    }
}
