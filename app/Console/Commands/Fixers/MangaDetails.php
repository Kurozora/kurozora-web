<?php

namespace App\Console\Commands\Fixers;

use App\Jobs\FixMangaDetails;
use App\Models\Manga;
use Illuminate\Console\Command;

class MangaDetails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:manga_details
                            {--dry-run : Show what would change without writing anything}
                            {--ignore-locks : Apply MyAnimeList values over fields people locked}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix manga details';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $daysSinceEpoch = intdiv(today()->getTimestamp(), 86400);

        $mangas = Manga::withoutGlobalScopes()
            ->where('mal_id', '!=', null)
            ->where('status_id', '!=', 9)
            ->whereRaw('`id` % 2 = ?', [$daysSinceEpoch % 2])
            ->pluck('mal_id');

        $this->info('Queueing ' . $mangas->count() . ' manga');

        $mangas->each(function ($malID) {
            FixMangaDetails::dispatch((string) $malID);
        });

        return Command::SUCCESS;
    }
}
