<?php

namespace App\Console\Commands\Feed;

use App\Models\FeedMessageDraft;
use Illuminate\Console\Command;

class PublishScheduledFeedMessages extends Command
{
    /**
     * The most posts a single run publishes.
     *
     * @var int
     */
    private const int BATCH_LIMIT = 200;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'feed:publish-scheduled {--dry-run : Only list the posts that are due}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Publish scheduled posts whose time has come.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $drafts = FeedMessageDraft::scheduled()
            ->where('scheduled_at', '<=', now())
            ->limit(self::BATCH_LIMIT)
            ->get();

        if ($this->option('dry-run')) {
            $this->info($drafts->count() . ' scheduled post(s) are due: ' . $drafts->pluck('id')->implode(', '));

            return Command::SUCCESS;
        }

        $publishedCount = $drafts
            ->filter(fn (FeedMessageDraft $draft) => rescue(fn () => $draft->publish(), false))
            ->count();

        $this->info("Published $publishedCount of {$drafts->count()} scheduled post(s).");

        return Command::SUCCESS;
    }
}
