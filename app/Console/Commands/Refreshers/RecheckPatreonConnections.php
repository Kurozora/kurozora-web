<?php

namespace App\Console\Commands\Refreshers;

use App\Services\PatreonService;
use Illuminate\Console\Command;

class RecheckPatreonConnections extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'patreon:recheck';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = "Rechecks every connected account's Patreon pledge status.";

    /**
     * Execute the console command.
     *
     * @param PatreonService $patreonService
     *
     * @return int
     */
    public function handle(PatreonService $patreonService): int
    {
        $patreonService->recheckAll();

        return Command::SUCCESS;
    }
}
