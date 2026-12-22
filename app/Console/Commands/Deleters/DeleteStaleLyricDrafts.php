<?php

namespace App\Console\Commands\Deleters;

use App\Models\SongLyricDraft;
use Illuminate\Console\Command;

class DeleteStaleLyricDrafts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'delete:stale_lyric_drafts {--dry-run : Count what would be deleted without deleting it}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Deletes unsent synced lyrics drafts that haven’t changed in a while.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $staleDrafts = SongLyricDraft::where('updated_at', '<', now()->subDays(SongLyricDraft::KEPT_DAYS));
        $count = $isDryRun ? $staleDrafts->count() : $staleDrafts->delete();

        $this->comment(($isDryRun ? '🧪 DRY-RUN: would delete ' : 'Deleted ') . trans_choice('{0} no lyrics drafts|{1} 1 lyrics draft|[2,*] :count lyrics drafts', $count) . '.');

        return Command::SUCCESS;
    }
}
