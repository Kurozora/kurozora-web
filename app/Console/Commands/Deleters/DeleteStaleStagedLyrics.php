<?php

namespace App\Console\Commands\Deleters;

use App\Models\ContributionChange;
use App\Models\SongLyric;
use Illuminate\Console\Command;

class DeleteStaleStagedLyrics extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'delete:stale_staged_lyrics {--dry-run : List what would be deleted without deleting it}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Deletes synced lyrics staged for a suggested change that no longer waits for review.';

    /**
     * The minutes staged lyrics are kept before they can be deleted.
     *
     * @var int
     */
    const int KEPT_MINUTES = 60;

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $waitingIDs = ContributionChange::awaitingReview()
            ->where('field', '=', 'synced_lyrics')
            ->pluck('new_value')
            ->map(fn (mixed $value) => is_array($value) ? (int) ($value['song_lyric_id'] ?? 0) : 0)
            ->filter()
            ->values()
            ->all();
        $staleLyrics = SongLyric::withTrashed()
            ->where('status', '=', 'pending')
            ->where('source', '=', 'user')
            ->where('created_at', '<', now()->subMinutes(self::KEPT_MINUTES))
            ->whereNotIn('id', $waitingIDs)
            ->get(['id', 'song_id', 'language']);

        foreach ($staleLyrics as $lyric) {
            $this->line('Song ' . $lyric->song_id . ': ' . $lyric->language . ' lyrics ' . $lyric->id);
        }

        if (!$isDryRun) {
            $staleLyrics->each->forceDelete();
        }

        $this->comment(($isDryRun ? '🧪 DRY-RUN: would delete ' : 'Deleted ') . trans_choice('{0} no staged lyrics|{1} 1 staged lyrics file|[2,*] :count staged lyrics files', $staleLyrics->count()) . '.');

        return Command::SUCCESS;
    }
}
