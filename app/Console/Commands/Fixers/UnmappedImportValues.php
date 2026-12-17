<?php

namespace App\Console\Commands\Fixers;

use App\Enums\Importer;
use App\Jobs\FixAnimeDetails;
use App\Jobs\FixEpisodeCharacters;
use App\Jobs\FixMangaDetails;
use App\Jobs\FixPersonDetails;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Manga;
use App\Models\Person;
use App\Models\UnmappedImportValue;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class UnmappedImportValues extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:unmapped_import_values
                            {--dry-run : List the titles that would be imported again without queueing them}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Imports held titles again once their unmapped values have an enum case';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');
        $unmappedImportValues = UnmappedImportValue::orderBy('id')
            ->get()
            ->filter(fn (UnmappedImportValue $unmappedImportValue) => $unmappedImportValue->isMapped())
            ->load(['model' => fn (MorphTo $query) => $query->withoutGlobalScopes()->morphWith([Episode::class => ['anime']])]);

        if ($unmappedImportValues->isEmpty()) {
            $this->info('No held title has a mapped value yet');
            return Command::SUCCESS;
        }

        $this->table(['Title', 'Enum', 'Name'], $unmappedImportValues->map(fn (UnmappedImportValue $unmappedImportValue) => [
            class_basename($unmappedImportValue->model_type) . ' ' . $unmappedImportValue->model_id,
            class_basename($unmappedImportValue->enum_type),
            $unmappedImportValue->name,
        ]));

        $jobs = [];

        foreach ($unmappedImportValues as $unmappedImportValue) {
            if ($unmappedImportValue->model === null) {
                if (!$isDryRun) {
                    $unmappedImportValue->delete();
                }

                continue;
            }

            $job = $this->importJob($unmappedImportValue);

            if ($job === null) {
                $this->warn('Can’t import ' . $unmappedImportValue->model_type . ' ' . $unmappedImportValue->model_id . ' again from ' . $unmappedImportValue->importer->description);
                continue;
            }

            $jobs[$job::class . ':' . $job->uniqueId()] = $job;
        }

        if ($isDryRun) {
            $this->info('Would queue ' . count($jobs) . ' imports');
            return Command::SUCCESS;
        }

        foreach ($jobs as $job) {
            dispatch($job);
        }

        $this->info('Queued ' . count($jobs) . ' imports');

        return Command::SUCCESS;
    }

    /**
     * The job that imports the held value's title again.
     *
     * @param UnmappedImportValue $unmappedImportValue
     *
     * @return FixAnimeDetails|FixMangaDetails|FixEpisodeCharacters|FixPersonDetails|null
     */
    private function importJob(UnmappedImportValue $unmappedImportValue): FixAnimeDetails|FixMangaDetails|FixEpisodeCharacters|FixPersonDetails|null
    {
        $model = $unmappedImportValue->model;

        if (!$unmappedImportValue->importer->is(Importer::MyAnimeList)) {
            return null;
        }

        return match (true) {
            $model instanceof Anime && $model->mal_id !== null => new FixAnimeDetails((string) $model->mal_id),
            $model instanceof Manga && $model->mal_id !== null => new FixMangaDetails((string) $model->mal_id),
            $model instanceof Episode && $model->anime?->mal_id !== null => new FixEpisodeCharacters((string) $model->anime->mal_id),
            $model instanceof Person && $model->mal_id !== null => new FixPersonDetails((string) $model->mal_id),
            default => null,
        };
    }
}
