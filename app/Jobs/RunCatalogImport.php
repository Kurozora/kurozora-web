<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;

/**
 * Runs a catalog import command on behalf of the staff member who started it.
 */
class RunCatalogImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public int $timeout = 3600;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public int $tries = 1;

    /**
     * The name of the command.
     *
     * @var string $command
     */
    public string $command;

    /**
     * The arguments and options of the command.
     *
     * @var array $arguments
     */
    public array $arguments;

    /**
     * The ID of the staff member who started the import.
     *
     * @var int $userID
     */
    public int $userID;

    /**
     * Create a new job instance.
     *
     * @param string $command
     * @param array  $arguments
     * @param int    $userID
     */
    public function __construct(string $command, array $arguments, int $userID)
    {
        $this->command = $command;
        $this->arguments = $arguments;
        $this->userID = $userID;
        $this->onQueue('scrape');
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $user = User::find($this->userID);

        if ($user !== null) {
            Auth::guard('web')->setUser($user);
        }

        try {
            Artisan::call($this->command, $this->arguments);
        } finally {
            Auth::guard('web')->forgetUser();
        }
    }
}
