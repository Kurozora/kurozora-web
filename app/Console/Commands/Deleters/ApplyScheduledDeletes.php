<?php

namespace App\Console\Commands\Deleters;

use App\Services\ContributionService;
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
    protected $description = 'Deletes the titles whose scheduled delete has waited long enough.';

    /**
     * Execute the console command.
     *
     * @param ContributionService $contributionService
     *
     * @return int
     */
    public function handle(ContributionService $contributionService): int
    {
        $appliedCount = $contributionService->applyDueDeletes();

        $this->info(trans_choice('{0} No delete was due.|{1} 1 title deleted.|[2,*] :count titles deleted.', $appliedCount));

        return Command::SUCCESS;
    }
}
