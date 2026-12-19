<?php

namespace App\Traits\Console;

use App\Models\ImportRun;
use App\Services\ContributionService;

trait ReportsImports
{
    /**
     * The outcome counts of the imports reported so far.
     *
     * @var array $importCounts
     */
    private array $importCounts = ['applied' => 0, 'suggested' => 0, 'locked' => 0, 'refused' => 0, 'unchanged' => 0, 'skipped' => 0];

    /**
     * Add up the outcome of each import and print what a dry run would do.
     *
     * @param array $labels
     * @param array $results
     *
     * @return void
     */
    protected function reportImports(array $labels, array $results): void
    {
        $isDryRun = ImportRun::current()?->is_dry_run ?? false;

        foreach ($results as $index => $result) {
            foreach ($result['counts'] as $outcome => $count) {
                $this->importCounts[$outcome] += $count;
            }

            if ($isDryRun) {
                foreach (ContributionService::dryRunLines($result) as $line) {
                    $this->line('🧪 [DRY-RUN] ' . $labels[$index] . ' ' . $line);
                }
            }
        }
    }

    /**
     * Print the outcome counts of the imports reported.
     *
     * @return void
     */
    protected function reportImportTotals(): void
    {
        $counts = $this->importCounts;
        $isDryRun = ImportRun::current()?->is_dry_run ?? false;

        $this->info(($isDryRun ? '🧪 [DRY-RUN] ' . $counts['applied'] . ' would change, ' . $counts['suggested'] . ' would be suggested, ' : $counts['applied'] . ' changed, ' . $counts['suggested'] . ' suggested, ')
            . $counts['locked'] . ' locked, ' . $counts['refused'] . ' refused, ' . $counts['unchanged'] . ' unchanged, ' . $counts['skipped'] . ' skipped.'
            . ($isDryRun ? ' Nothing was saved.' : ''));
    }
}
