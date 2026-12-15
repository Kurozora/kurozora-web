<?php

namespace App\Jobs;

use App\Enums\ContributionStatus;
use App\Enums\ImportRunStatus;
use App\Models\Contribution;
use App\Models\ImportRun;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Deletes the history importers wrote once their runs are a month old.
 */
class PruneImportHistory implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of days an importer's history is kept after its run finished.
     *
     * @var int
     */
    const int KEPT_DAYS = 30;

    /**
     * The number of hours after which a run still marked running counts as failed.
     *
     * @var int
     */
    const int STALE_RUN_HOURS = 24;

    /**
     * The number of contributions deleted per statement.
     *
     * @var int
     */
    const int CHUNK_SIZE = 1000;

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        ImportRun::where('status', '=', ImportRunStatus::Running)
            ->where('started_at', '<', now()->subHours(self::STALE_RUN_HOURS))
            ->update([
                'status' => ImportRunStatus::Failed,
                'finished_at' => now(),
            ]);

        $expiredRunIDs = ImportRun::select('id')
            ->where('finished_at', '<', now()->subDays(self::KEPT_DAYS));

        do {
            $contributionIDs = Contribution::whereIn('import_run_id', $expiredRunIDs)
                ->whereNull('user_id')
                ->where('status', '!=', ContributionStatus::Pending)
                ->limit(self::CHUNK_SIZE)
                ->pluck('id');

            Contribution::whereKey($contributionIDs)->delete();
        } while ($contributionIDs->count() === self::CHUNK_SIZE);
    }
}
