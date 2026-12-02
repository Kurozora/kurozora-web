<?php

namespace App\Console\Commands\Fixers;

use App\Models\Anime;
use App\Models\Casting;
use App\Models\Game;
use App\Models\Manga;
use App\Models\MediaCast;
use DB;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Laravel\Telescope\Telescope;
use Pulse;

class MediaCasts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:media_casts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Copy the anime, manga, and game cast rows missing from castings and media_casts.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        Pulse::stopRecording();
        Telescope::stopRecording();

        $chunkSize = 2000;
        $sources = [
            'anime_casts' => [Anime::class, 'anime_id', true],
            'manga_casts' => [Manga::class, 'manga_id', false],
            'game_casts' => [Game::class, 'game_id', true],
        ];

        foreach ($sources as $table => [$modelClass, $modelColumn, $hasVoiceActors]) {
            $readCount = 0;
            $importedCount = 0;
            $morphClass = (new $modelClass)->getMorphClass();
            $columns = ['id', $modelColumn, 'character_id', 'cast_role_id', 'created_at', 'updated_at', 'deleted_at'];

            if ($hasVoiceActors) {
                array_push($columns, 'person_id', 'language_id');
            }

            DB::table($table)
                ->select($columns)
                ->chunkById($chunkSize, function (Collection $casts) use ($morphClass, $modelColumn, &$readCount, &$importedCount) {
                    DB::transaction(function () use ($casts, $morphClass, $modelColumn, &$importedCount) {
                        $castingIDs = $this->castingIDs($casts);

                        $importedCount += MediaCast::insertOrIgnore($casts->map(fn (object $cast) => [
                            'model_type' => $morphClass,
                            'model_id' => $cast->{$modelColumn},
                            'casting_id' => $castingIDs[$this->castingKey($this->performance($cast))],
                            'cast_role_id' => $cast->cast_role_id,
                            'created_at' => $cast->created_at,
                            'updated_at' => $cast->updated_at,
                            'deleted_at' => $cast->deleted_at,
                        ])->all());
                    });

                    $readCount += $casts->count();
                });

            $this->info($table . ': imported ' . $importedCount . ' of ' . $readCount . ' row(s).');
        }

        $this->info('castings: ' . Casting::count() . ', media_casts: ' . MediaCast::withoutGlobalScopes()->count());

        Pulse::startRecording();
        Telescope::startRecording();

        return Command::SUCCESS;
    }

    /**
     * Create the castings of the given cast rows and return their IDs by key.
     *
     * @param Collection $casts
     *
     * @return array<string, int>
     */
    protected function castingIDs(Collection $casts): array
    {
        $now = now();
        $performances = $casts->map(fn (object $cast) => $this->performance($cast))
            ->unique(fn (array $performance) => $this->castingKey($performance))
            ->values();

        Casting::insertOrIgnore($performances->map(fn (array $performance) => $performance + [
            'created_at' => $now,
            'updated_at' => $now,
        ])->all());

        $characterIDs = $performances->pluck('character_id')->filter()->unique()->values()->all();
        $personIDs = $performances->whereNull('character_id')->pluck('person_id')->filter()->unique()->values()->all();

        return Casting::query()
            ->whereIn('character_id', $characterIDs)
            ->orWhere(function (Builder $query) use ($personIDs) {
                $query->whereNull('character_id')
                    ->whereIn('person_id', $personIDs);
            })
            ->orWhere(function (Builder $query) {
                $query->whereNull('character_id')
                    ->whereNull('person_id');
            })
            ->get(['id', 'character_id', 'person_id', 'language_id'])
            ->mapWithKeys(fn (Casting $casting) => [$this->castingKey($casting->getAttributes()) => $casting->id])
            ->all();
    }

    /**
     * Get the character, person, and language of a cast row.
     *
     * @param object $cast
     *
     * @return array
     */
    protected function performance(object $cast): array
    {
        return [
            'character_id' => $cast->character_id,
            'person_id' => $cast->person_id ?? null,
            'language_id' => $cast->language_id ?? null,
        ];
    }

    /**
     * Get the unique key of a casting.
     *
     * @param array $performance
     *
     * @return string
     */
    protected function castingKey(array $performance): string
    {
        return ($performance['character_id'] ?? 0) . ':' . ($performance['person_id'] ?? 0) . ':' . ($performance['language_id'] ?? 0);
    }
}
