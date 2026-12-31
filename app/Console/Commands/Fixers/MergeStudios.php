<?php

namespace App\Console\Commands\Fixers;

use App\Models\Media;
use App\Models\MediaPublisher;
use App\Models\MediaStudio;
use App\Models\PreviousSlug;
use App\Models\Studio;
use App\Models\UserFavorite;
use DB;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use JsonException;
use Laravel\Telescope\Telescope;
use Pulse;
use Throwable;

class MergeStudios extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:merge_studios
                            {pairs?* : Each pair as the ID to keep and the ID to merge into it, like 2334:2939}
                            {--dry-run : List what would change without changing it}
                            {--revert= : Put back the rows saved in a snapshot file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Merge duplicate studios into the one kept, moving their titles, filling its blanks, and redirecting their pages.';

    /**
     * The studio fields filled from the duplicate when the kept studio has none.
     *
     * @var string[]
     */
    const array FILLED_FIELDS = ['mal_id', 'japanese_name', 'alternative_names', 'about', 'address', 'website_urls', 'social_urls', 'founded_at', 'defunct_at'];

    /**
     * Execute the console command.
     *
     * @return int
     * @throws JsonException
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        if ($this->option('revert') !== null) {
            return $this->revert($this->option('revert'), $isDryRun);
        }

        $pairs = [];

        foreach ($this->argument('pairs') as $pair) {
            if (!preg_match('/^(\d+):(\d+)$/', $pair, $matches) || $matches[1] === $matches[2]) {
                $this->error('“' . $pair . '” isn’t a pair like 2334:2939.');
                return Command::FAILURE;
            }

            $pairs[] = [(int) $matches[1], (int) $matches[2]];
        }

        if (empty($pairs)) {
            $this->error('Pass at least one pair, like 2334:2939.');
            return Command::FAILURE;
        }

        Pulse::stopRecording();
        Telescope::stopRecording();

        $snapshot = ['studios' => [], 'media_studios' => [], 'media_publishers' => [], 'media' => [], 'previous_slugs' => []];
        $plans = [];

        foreach ($pairs as [$keptID, $mergedID]) {
            $plan = $this->plan($keptID, $mergedID);

            if (is_string($plan)) {
                $this->error($keptID . ':' . $mergedID . ': ' . $plan);
                continue;
            }

            $plans[] = $plan;
            $this->printPlan($plan);
        }

        if ($isDryRun || empty($plans)) {
            $this->warn('🧪 DRY-RUN: nothing merged.');
            $this->resumeRecording();
            return Command::SUCCESS;
        }

        $snapshotFile = storage_path('app/merge-studios/' . now()->format('Y-m-d-His') . '.json');
        File::ensureDirectoryExists(dirname($snapshotFile));

        foreach ($plans as $plan) {
            try {
                DB::transaction(function () use ($plan, &$snapshot) {
                    $this->merge($plan, $snapshot);
                });
            } catch (Throwable $throwable) {
                $this->error($plan['label'] . ': not merged. ' . $throwable->getMessage());
            }
        }

        File::put($snapshotFile, json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        $this->info('Saved what changed to ' . $snapshotFile);
        $this->info('Undo with: php artisan fix:merge_studios --revert=' . $snapshotFile);
        $this->resumeRecording();

        return Command::SUCCESS;
    }

    /**
     * What merging one studio into another does.
     *
     * @param int $keptID
     * @param int $mergedID
     *
     * @return array|string The plan, or why the pair can't be merged.
     */
    protected function plan(int $keptID, int $mergedID): array|string
    {
        $kept = Studio::withoutGlobalScopes()->find($keptID);
        $merged = Studio::withoutGlobalScopes()->find($mergedID);

        if ($kept === null || $merged === null) {
            return 'one of the studios doesn’t exist or was already removed.';
        }

        if ((int) $kept->getRawOriginal('type') !== (int) $merged->getRawOriginal('type')) {
            return 'the studios are of different types.';
        }

        if (UserFavorite::where('favorable_type', '=', $merged->getMorphClass())->where('favorable_id', '=', $merged->id)->exists()) {
            return 'people favorited the studio to merge, which this command doesn’t move.';
        }

        $links = MediaStudio::where('studio_id', '=', $merged->id)->get();
        $keptLinks = MediaStudio::withTrashed()
            ->where('studio_id', '=', $kept->id)
            ->get()
            ->keyBy(fn (MediaStudio $link) => $link->model_type . ':' . $link->model_id);
        $filledFields = array_values(array_filter(self::FILLED_FIELDS, fn (string $field) => blank($kept->getRawOriginal($field)) && filled($merged->getRawOriginal($field))));
        $keptCollections = $kept->media()->pluck('collection_name')->unique()->all();

        return [
            'label' => $merged->name . ' ' . $merged->id . ' into ' . $kept->id,
            'kept' => $kept,
            'merged' => $merged,
            'links' => $links->map(fn (MediaStudio $link) => [$link, $keptLinks->get($link->model_type . ':' . $link->model_id)])->all(),
            'filledFields' => $filledFields,
            'media' => $merged->media()->whereNotIn('collection_name', $keptCollections)->get(),
        ];
    }

    /**
     * Print what merging one studio does.
     *
     * @param array $plan
     *
     * @return void
     */
    protected function printPlan(array $plan): void
    {
        $this->line($plan['label'] . ':');

        foreach ($plan['links'] as [$link, $keptLink]) {
            $title = class_basename($link->model_type) . ' ' . $link->model_id;
            $roles = implode(', ', array_filter(MediaStudio::ROLE_FLAGS, fn (string $flag) => $link->getAttribute($flag))) ?: 'no role';

            $this->line('  ' . $title . ' (' . $roles . '): ' . ($keptLink === null ? 'moved' : 'roles added to the kept studio’s link'));
        }

        foreach ($plan['filledFields'] as $field) {
            $this->line('  ' . $field . ' filled in');
        }

        foreach ($plan['media'] as $media) {
            $this->line('  ' . $media->collection_name . ' image moved');
        }

        $this->line('  ' . $plan['merged']->slug . ' redirects to ' . $plan['kept']->slug);
    }

    /**
     * Merge one studio into another and note the rows as they were.
     *
     * @param array $plan
     * @param array $snapshot
     *
     * @return void
     */
    protected function merge(array $plan, array &$snapshot): void
    {
        $kept = $plan['kept'];
        $merged = $plan['merged'];
        $snapshot['studios'][] = $kept->getRawOriginal();
        $snapshot['studios'][] = $merged->getRawOriginal();

        foreach ($plan['links'] as [$link, $keptLink]) {
            $snapshot['media_studios'][] = $link->getRawOriginal();

            if ($keptLink === null) {
                $link->update(['studio_id' => $kept->id]);
                continue;
            }

            $snapshot['media_studios'][] = $keptLink->getRawOriginal();
            $roles = [];

            foreach (MediaStudio::ROLE_FLAGS as $flag) {
                $roles[$flag] = $link->getAttribute($flag) || (!$keptLink->trashed() && $keptLink->getAttribute($flag));
            }

            $keptLink->fill($roles);

            if ($keptLink->trashed()) {
                $keptLink->restore();
            } else {
                $keptLink->save();
            }

            $link->delete();
        }

        foreach (DB::table(MediaPublisher::TABLE_NAME)->where('studio_id', '=', $merged->id)->get() as $row) {
            $snapshot['media_publishers'][] = (array) $row;
            $publication = DB::table(MediaPublisher::TABLE_NAME)->where('id', '=', $row->id);
            $isKept = DB::table(MediaPublisher::TABLE_NAME)
                ->where('model_type', '=', $row->model_type)
                ->where('model_id', '=', $row->model_id)
                ->where('language_id', '=', $row->language_id)
                ->where('studio_id', '=', $kept->id)
                ->exists();
            $isKept ? $publication->delete() : $publication->update(['studio_id' => $kept->id]);
        }

        if (in_array('mal_id', $plan['filledFields'], true)) {
            $merged->update(['mal_id' => null]);
        }

        foreach ($plan['filledFields'] as $field) {
            $kept->setAttribute($field, $merged->getAttribute($field));
        }

        $kept->save();

        foreach ($plan['media'] as $media) {
            $snapshot['media'][] = $media->getRawOriginal();
            $media->update(['model_id' => $kept->id]);
        }

        $merged->update(['successor_id' => $kept->id]);
        $merged->delete();

        $previousSlug = PreviousSlug::updateOrCreate([
            'model_type' => $kept->getMorphClass(),
            'slug' => $merged->slug,
        ], [
            'model_id' => $kept->id,
        ]);
        $snapshot['previous_slugs'][] = $previousSlug->id;

        $this->info($plan['label'] . ': merged.');
    }

    /**
     * Put back the rows saved in a snapshot file.
     *
     * @param string $snapshotFile
     * @param bool   $isDryRun
     *
     * @return int
     * @throws JsonException
     */
    protected function revert(string $snapshotFile, bool $isDryRun): int
    {
        if (!is_file($snapshotFile)) {
            $this->error("Snapshot file $snapshotFile not found.");
            return Command::FAILURE;
        }

        $snapshot = json_decode(File::get($snapshotFile), true, flags: JSON_THROW_ON_ERROR);

        $this->line('Puts back ' . count($snapshot['studios']) . ' studio(s), ' . count($snapshot['media_studios']) . ' title link(s) and ' . count($snapshot['media']) . ' image(s), and removes ' . count($snapshot['previous_slugs']) . ' redirect(s).');

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: nothing put back.');
            return Command::SUCCESS;
        }

        DB::transaction(function () use ($snapshot) {
            PreviousSlug::whereKey($snapshot['previous_slugs'])->delete();

            foreach ($snapshot['studios'] as $row) {
                DB::table(Studio::TABLE_NAME)->where('id', '=', $row['id'])->update(['mal_id' => null]);
            }

            foreach ($snapshot['studios'] as $row) {
                DB::table(Studio::TABLE_NAME)->where('id', '=', $row['id'])->update($row);
            }

            foreach ($snapshot['media_studios'] as $row) {
                DB::table(MediaStudio::TABLE_NAME)->where('id', '=', $row['id'])->update($row);
            }

            foreach ($snapshot['media_publishers'] ?? [] as $row) {
                DB::table(MediaPublisher::TABLE_NAME)->updateOrInsert(['id' => $row['id']], $row);
            }

            foreach ($snapshot['media'] as $row) {
                DB::table((new Media)->getTable())->where('id', '=', $row['id'])->update($row);
            }
        });

        Studio::refreshTVRatings(array_column($snapshot['studios'], 'id'), (new Studio)->getConnectionName());

        $this->info('Put back.');

        return Command::SUCCESS;
    }

    /**
     * Start recording requests again.
     *
     * @return void
     */
    protected function resumeRecording(): void
    {
        Pulse::startRecording();
        Telescope::startRecording();
    }
}
