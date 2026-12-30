<?php

namespace App\Console\Commands\Feed;

use App\Models\PostPoll;
use App\Support\PollRelease;
use Illuminate\Console\Command;

class ReschedulePolls extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'feed:reschedule-polls {--dry-run : Only list the polls that would change}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Move the end of open polls along with the release that closes them.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $rescheduledIDs = [];

        PostPoll::with(['closesWith'])
            ->whereNotNull('closes_with_id')
            ->where('ends_at', '>', now())
            ->chunkById(200, function ($polls) use (&$rescheduledIDs) {
                foreach ($polls as $poll) {
                    $date = $poll->closesWith === null ? null : PollRelease::date($poll->closesWith);

                    if ($date === null || $date->equalTo($poll->ends_at)) {
                        continue;
                    }

                    $rescheduledIDs[] = $poll->id;

                    if (!$this->option('dry-run')) {
                        $poll->update(['ends_at' => $date]);
                    }
                }
            });

        $this->info(count($rescheduledIDs) . ' poll(s) follow a new date: ' . implode(', ', $rescheduledIDs));

        return Command::SUCCESS;
    }
}