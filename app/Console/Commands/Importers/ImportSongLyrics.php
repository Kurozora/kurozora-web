<?php

namespace App\Console\Commands\Importers;

use App\Exceptions\LyricsImportException;
use App\Models\Song;
use App\Models\SongLyric;
use App\Services\SongLyricsImporter;
use Illuminate\Console\Command;

class ImportSongLyrics extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:song_lyrics {path? : A .ttml file or a directory of {appleMusicID}.ttml files}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Imports Apple Music TTML lyrics into the song_lyrics tables.';

    /**
     * Execute the console command.
     *
     * @param SongLyricsImporter $importer
     *
     * @return int
     */
    public function handle(SongLyricsImporter $importer): int
    {
        $path = $this->argument('path') ?? storage_path('app/lyrics');
        $files = is_dir($path) ? glob(rtrim($path, '/') . '/*.ttml') : [$path];

        if (empty($files)) {
            $this->error("No .ttml files found at: $path");

            return Command::FAILURE;
        }

        foreach ($files as $file) {
            $this->importFile($importer, $file);
        }

        return Command::SUCCESS;
    }

    /**
     * Imports a single TTML file.
     *
     * @param SongLyricsImporter $importer
     * @param string             $file
     *
     * @return void
     */
    private function importFile(SongLyricsImporter $importer, string $file): void
    {
        $appleMusicID = (int) pathinfo($file, PATHINFO_FILENAME);
        $song = Song::where('am_id', $appleMusicID)->first();

        if ($song === null) {
            $this->warn("Skipped $appleMusicID: no song with that Apple Music ID.");

            return;
        }

        try {
            $lyrics = $importer->parse((string) file_get_contents($file));
        } catch (LyricsImportException $exception) {
            $this->warn("Skipped $appleMusicID: " . $exception->getMessage());

            return;
        }

        if (SongLyric::where('song_id', $song->id)
            ->where('source', 'apple')
            ->where('language', $lyrics['language'])
            ->exists()) {
            $this->warn("Skipped $song->id: already exists.");

            return;
        }

        $importer->import($song, $lyrics);

        $this->info("Imported $appleMusicID: {$lyrics['timing']}, {$lyrics['language']}.");
    }
}
