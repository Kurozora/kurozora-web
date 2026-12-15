<?php

namespace App\Console\Commands\Deleters;

use App\Services\ContributionService;
use App\Services\TitleMergeService;
use Illuminate\Console\Command;

class ApplyScheduledDeletes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'delete:scheduled_titles';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Deletes and merges the titles whose scheduled delete or merge has waited long enough.';

    /**
     * Execute the console command.
     *
     * @param ContributionService $contributionService
     * @param TitleMergeService   $titleMergeService
     *
     * @return int
     */
    public function handle(ContributionService $contributionService, TitleMergeService $titleMergeService): int
    {
        $deletedCount = $contributionService->applyDueDeletes();
        $mergedCount = $titleMergeService->applyDueMerges();

        $this->info(trans_choice('{0} No delete was due.|{1} 1 title deleted.|[2,*] :count titles deleted.', $deletedCount));
        $this->info(trans_choice('{0} No merge was due.|{1} 1 title merged.|[2,*] :count titles merged.', $mergedCount));

        return Command::SUCCESS;
    }
}
