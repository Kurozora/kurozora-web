<?php

namespace App\Console\Commands\Deleters;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use JsonException;
use Laravel\Nova\Actions\ActionEvent;
use Laravel\Telescope\Telescope;
use Pulse;

class DeleteOrphanedActionEvents extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'delete:orphaned_action_events
                            {--dry-run : List what would be deleted without deleting it.}
                            {--revert= : Restore the rows saved in a snapshot file.}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete Nova action history whose model class no longer exists.';

    /**
     * The columns that name a model class.
     *
     * @var string[]
     */
    protected const array TYPE_COLUMNS = [
        'actionable_type',
        'target_type',
        'model_type',
    ];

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

        Pulse::stopRecording();
        Telescope::stopRecording();

        $missingTypes = collect(self::TYPE_COLUMNS)
            ->flatMap(fn (string $column) => ActionEvent::query()->distinct()->whereNotNull($column)->pluck($column))
            ->unique()
            ->reject(fn (string $type) => class_exists(Relation::getMorphedModel($type) ?? $type))
            ->values()
            ->all();

        if (empty($missingTypes)) {
            $this->info('Every action event names a class that exists.');
            $this->resumeRecording();
            return Command::SUCCESS;
        }

        $actionEvents = ActionEvent::query()
            ->where(function ($query) use ($missingTypes) {
                foreach (self::TYPE_COLUMNS as $column) {
                    $query->orWhereIn($column, $missingTypes);
                }
            })
            ->orderBy('id')
            ->get();

        foreach ($actionEvents as $actionEvent) {
            $this->line(sprintf('  %6d  %-8s %s %d  %s', $actionEvent->id, $actionEvent->name, $actionEvent->actionable_type, $actionEvent->actionable_id, $actionEvent->created_at));
        }

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: would delete ' . $actionEvents->count() . ' action event(s). Nothing deleted.');
            $this->resumeRecording();
            return Command::SUCCESS;
        }

        $snapshotFile = storage_path('app/orphaned-action-events/' . now()->format('Y-m-d-His') . '.json');
        File::ensureDirectoryExists(dirname($snapshotFile));
        File::put($snapshotFile, json_encode(
            $actionEvents->map(fn (ActionEvent $actionEvent) => $actionEvent->getAttributes())->values()->all(),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ));

        DB::transaction(function () use ($actionEvents) {
            ActionEvent::whereKey($actionEvents->modelKeys())->delete();
        });

        $this->info('Deleted ' . $actionEvents->count() . ' action event(s).');
        $this->info('Saved the deleted rows to ' . $snapshotFile);
        $this->info('Undo with: php artisan delete:orphaned_action_events --revert=' . $snapshotFile);

        $this->resumeRecording();

        return Command::SUCCESS;
    }

    /**
     * Restore the rows saved in a snapshot file.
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

        $rows = json_decode(File::get($snapshotFile), true, flags: JSON_THROW_ON_ERROR);

        $this->line('Restores ' . count($rows) . ' action event(s).');

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: nothing restored.');
            return Command::SUCCESS;
        }

        DB::transaction(function () use ($rows) {
            ActionEvent::insertOrIgnore($rows);
        });

        $this->info('Restored.');

        return Command::SUCCESS;
    }

    /**
     * Turn Pulse and Telescope back on.
     *
     * @return void
     */
    protected function resumeRecording(): void
    {
        Pulse::startRecording();
        Telescope::startRecording();
    }
}
