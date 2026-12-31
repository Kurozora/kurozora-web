<?php

namespace App\Console\Commands\Importers;

use App\Enums\LockScope;
use App\Models\Anime;
use App\Models\FieldLock;
use App\Models\MediaProvider;
use App\Models\Provider;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Laravel\Pulse\Facades\Pulse;
use Laravel\Telescope\Telescope;

class ImportMediaProviders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:media_providers
                            {path? : The collected pages}
                            {--revert= : Remove the pages added by the run that started at this time}
                            {--dry-run : Report what would change without writing it}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Imports the pages anime can be watched on.';

    /**
     * The number of rows handled per query.
     *
     * @var int
     */
    protected const int CHUNK_SIZE = 500;

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $path = (string) $this->argument('path');

        if ($this->option('revert') === null && !is_file($path)) {
            $this->error('No file at ' . $path . '.');

            return Command::FAILURE;
        }

        Pulse::stopRecording();
        Telescope::stopRecording();

        try {
            if ($this->option('dry-run')) {
                $this->warn('Dry run. Nothing will be written.');
            }

            if ($this->option('revert') !== null) {
                $this->revert(Carbon::parse($this->option('revert')));
            } else {
                $this->import($path);
            }
        } finally {
            Pulse::startRecording();
            Telescope::startRecording();
        }

        return Command::SUCCESS;
    }

    /**
     * Import the collected pages.
     *
     * @param string $path
     *
     * @return void
     */
    protected function import(string $path): void
    {
        $providerIDs = Provider::withoutGlobalScopes()->whereNull('deleted_at')->pluck('id', 'slug');
        $startedAt = now()->startOfSecond();
        $counts = ['added' => 0, 'updated' => 0, 'kept' => 0, 'removed' => 0, 'locked' => 0, 'missing' => 0, 'invalid' => 0];

        LazyCollection::make(function () use ($path) {
            $handle = fopen($path, 'rb');

            try {
                while (($line = fgets($handle)) !== false) {
                    yield json_decode($line, true, flags: JSON_THROW_ON_ERROR);
                }
            } finally {
                fclose($handle);
            }
        })
            ->chunk(self::CHUNK_SIZE)
            ->each(function (LazyCollection $pages) use ($providerIDs, $startedAt, &$counts) {
                foreach ($this->importChunk($pages->values()->all(), $providerIDs->all(), $startedAt) as $outcome => $count) {
                    $counts[$outcome] += $count;
                }
            });

        $this->line('  ' . $counts['added'] . ' added, ' . $counts['updated'] . ' with new countries, ' . $counts['kept'] . ' already there.');
        $this->line('  ' . $counts['removed'] . ' removed by people, ' . $counts['locked'] . ' locked, ' . $counts['missing'] . ' without a title, ' . $counts['invalid'] . ' invalid.');

        if (!$this->option('dry-run') && $counts['added'] > 0) {
            $this->info('Undo with: php artisan import:media_providers --revert="' . $startedAt->toDateTimeString() . '"');
        }
    }

    /**
     * Import one chunk of collected pages.
     *
     * @param array  $pages
     * @param array  $providerIDs
     * @param Carbon $startedAt
     *
     * @return array
     */
    protected function importChunk(array $pages, array $providerIDs, Carbon $startedAt): array
    {
        $counts = ['added' => 0, 'updated' => 0, 'kept' => 0, 'removed' => 0, 'locked' => 0, 'missing' => 0, 'invalid' => 0];
        $morphClass = (new Anime)->getMorphClass();
        $animeIDs = array_unique(array_column($pages, 'id'));
        $present = Anime::withoutGlobalScopes()->whereNull('deleted_at')->whereKey($animeIDs)->pluck('id')->flip();
        $locked = FieldLock::where('model_type', '=', $morphClass)
            ->whereIn('model_id', $animeIDs)
            ->whereNull('released_at')
            ->whereNull('field')
            ->whereRaw('(blocks & ?) <> 0', [LockScope::Importers])
            ->pluck('model_id')
            ->flip();
        $existing = MediaProvider::withTrashed()
            ->where('model_type', '=', $morphClass)
            ->whereIn('model_id', $animeIDs)
            ->get()
            ->keyBy(fn (MediaProvider $mediaProvider) => $mediaProvider->model_id . '-' . $mediaProvider->provider_id . '-' . $mediaProvider->url);
        $added = [];

        foreach ($pages as $page) {
            $providerID = $providerIDs[$page['provider']] ?? null;

            if ($providerID === null || !str_starts_with($page['url'], 'https://') || strlen($page['url']) > 255) {
                $counts['invalid']++;
                continue;
            }

            $mediaProvider = $existing->get($page['id'] . '-' . $providerID . '-' . $page['url']);
            $countries = collect($mediaProvider?->countries)->merge($page['countries'])->unique()->sort()->values()->all() ?: null;
            $outcome = match (true) {
                !$present->has($page['id']) => 'missing',
                $locked->has($page['id']) => 'locked',
                $mediaProvider === null => 'added',
                $mediaProvider->trashed() => 'removed',
                $mediaProvider->countries !== $countries => 'updated',
                default => 'kept',
            };
            $counts[$outcome]++;

            if ($outcome === 'added') {
                $added[] = [
                    'model_type' => $morphClass,
                    'model_id' => $page['id'],
                    'provider_id' => $providerID,
                    'url' => $page['url'],
                    'countries' => $countries === null ? null : json_encode($countries, JSON_THROW_ON_ERROR),
                    'created_at' => $startedAt,
                    'updated_at' => $startedAt,
                ];
            } else if ($outcome === 'updated' && !$this->option('dry-run')) {
                MediaProvider::whereKey($mediaProvider->id)->update(['countries' => json_encode($countries, JSON_THROW_ON_ERROR)]);
            }
        }

        if (!empty($added) && !$this->option('dry-run')) {
            DB::table(MediaProvider::TABLE_NAME)->insertOrIgnore($added);
        }

        return $counts;
    }

    /**
     * Remove the pages added by one run.
     *
     * @param Carbon $startedAt
     *
     * @return void
     */
    protected function revert(Carbon $startedAt): void
    {
        $query = DB::table(MediaProvider::TABLE_NAME)->where('created_at', '=', $startedAt);

        $this->line('  ' . ($this->option('dry-run') ? $query->count() : $query->delete()) . ' page(s) removed.');
    }
}
