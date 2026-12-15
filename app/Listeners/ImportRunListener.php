<?php

namespace App\Listeners;

use App\Services\ImportRunTracker;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;

class ImportRunListener
{
    /**
     * Open or join an import run when a catalog command starts.
     *
     * @param CommandStarting $event
     *
     * @return void
     */
    public function handleCommandStarting(CommandStarting $event): void
    {
        app(ImportRunTracker::class)->start((string) $event->command, $event->input);
    }

    /**
     * Close the import run when the catalog command that opened it finishes.
     *
     * @param CommandFinished $event
     *
     * @return void
     */
    public function handleCommandFinished(CommandFinished $event): void
    {
        app(ImportRunTracker::class)->finish((string) $event->command, $event->exitCode);
    }
}
