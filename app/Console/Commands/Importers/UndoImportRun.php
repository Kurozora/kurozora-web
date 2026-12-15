<?php

namespace App\Console\Commands\Importers;

use App\Enums\ChangeStatus;
use App\Enums\ContributionKind;
use App\Enums\ContributionStatus;
use App\Enums\ImportRunStatus;
use App\Jobs\PruneImportHistory;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Models\ImportRun;
use App\Models\UserLibrary;
use App\Services\ContributionService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use JsonException;
use Laravel\Telescope\Telescope;
use Pulse;
use Throwable;

class UndoImportRun extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:undo
                            {run? : The ID of the import run to undo}
                            {--dry-run : List what would be undone without changing anything}
                            {--revert= : Redo what an undo saved in a snapshot file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Undo what an import run changed that is still current, and delete the titles it created that nobody has used since.';

    /**
     * Execute the console command.
     *
     * @param ContributionService $contributionService
     *
     * @return int
     * @throws JsonException
     */
    public function handle(ContributionService $contributionService): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        if ($this->option('revert') !== null) {
            return $this->redo($this->option('revert'), $isDryRun, $contributionService);
        }

        $run = $this->argument('run') === null ? null : ImportRun::find($this->argument('run'));
        $refusal = $this->refusal($run);

        if ($refusal !== null) {
            $this->error($refusal);
            return Command::FAILURE;
        }

        $contributions = Contribution::where('import_run_id', '=', $run->id)
            ->whereNull('user_id')
            ->where('status', '=', ContributionStatus::Applied)
            ->with(['fieldChanges' => function ($query) {
                $query->where('status', '=', ChangeStatus::Applied);
            }])
            ->orderBy('id')
            ->get();

        if ($contributions->isEmpty()) {
            $this->info('Run ' . $run->id . ' recorded no changes.');
            return Command::SUCCESS;
        }

        $steps = $contributions->groupBy(fn (Contribution $contribution) => $contribution->model_type . ':' . $contribution->model_id)
            ->map(fn (Collection $entityContributions) => $this->plan($entityContributions, $contributionService))
            ->values();

        $this->printSteps($steps);

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: run ' . $run->id . ' left as it is.');
            return Command::SUCCESS;
        }

        Pulse::stopRecording();
        Telescope::stopRecording();

        $snapshotFile = storage_path('app/import-undo/run-' . $run->id . '-' . now()->format('Y-m-d-His') . '.json');
        File::ensureDirectoryExists(dirname($snapshotFile));
        File::put($snapshotFile, json_encode([
            'run' => $run->id,
            'steps' => $steps->whereNotNull('entity')
                ->map(fn (array $step) => [
                    'model_type' => $step['entity']->getMorphClass(),
                    'model_id' => $step['entity']->getKey(),
                    'fields' => $step['fields'],
                    'delete' => $step['delete'],
                    'restore' => $step['restore'],
                ])
                ->values()
                ->all(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        foreach ($steps->whereNotNull('entity') as $step) {
            try {
                if ($step['delete']) {
                    $contributionService->deleteForRun($step['entity'], $run, $step['revertsContributionID']);
                } else if ($step['restore']) {
                    $contributionService->restoreForRun($step['entity'], $run, $step['revertsContributionID']);
                } else if (!empty($step['fields'])) {
                    foreach ($contributionService->setFieldsForRun($step['entity'], $step['fields'], $run, ContributionKind::Revert, $step['revertsContributionID']) as $key) {
                        $this->line($step['label'] . ' ' . $key . ': left alone, changed just now');
                    }
                }
            } catch (Throwable $throwable) {
                $this->error($step['label'] . ': not undone. ' . $throwable->getMessage());
            }
        }

        $run->update(['status' => ImportRunStatus::Undone]);

        Pulse::startRecording();
        Telescope::startRecording();

        $this->info('Run ' . $run->id . ' undone.');
        $this->info('Saved what was undone to ' . $snapshotFile);
        $this->info('Redo with: php artisan import:undo --revert=' . $snapshotFile);

        return Command::SUCCESS;
    }

    /**
     * Why the run can't be undone.
     *
     * @param ImportRun|null $run
     *
     * @return string|null
     */
    protected function refusal(?ImportRun $run): ?string
    {
        return match (true) {
            $run === null => 'Pass the ID of an import run.',
            $run->is_dry_run => 'Run ' . $run->id . ' was a dry run and changed nothing.',
            $run->status->is(ImportRunStatus::Running) => 'Run ' . $run->id . ' is still running.',
            $run->status->is(ImportRunStatus::Undone) => 'Run ' . $run->id . ' was already undone. Redo it with --revert and the snapshot file the undo saved.',
            $run->finished_at?->lt(now()->subDays(PruneImportHistory::KEPT_DAYS)) ?? false => 'Run ' . $run->id . ' finished more than ' . PruneImportHistory::KEPT_DAYS . ' days ago, so its history was deleted.',
            default => null,
        };
    }

    /**
     * What undoing the run does to one entity.
     *
     * @param Collection          $entityContributions
     * @param ContributionService $contributionService
     *
     * @return array
     */
    protected function plan(Collection $entityContributions, ContributionService $contributionService): array
    {
        $firstContribution = $entityContributions->first();
        $modelClass = Relation::getMorphedModel($firstContribution->model_type) ?? $firstContribution->model_type;
        $entity = $modelClass::withoutGlobalScopes()
            ->with(['translations'])
            ->find($firstContribution->model_id);
        $step = ['entity' => $entity, 'label' => class_basename($modelClass) . ' ' . $firstContribution->model_id, 'fields' => [], 'notes' => [], 'delete' => false, 'restore' => false, 'revertsContributionID' => $entityContributions->last()->id];

        if ($entity === null) {
            return ['entity' => null, 'notes' => ['' => 'no longer exists']] + $step;
        }

        $step['label'] .= ' (' . $entity->title . ')';
        $isTrashed = method_exists($entity, 'trashed') && $entity->trashed();
        $creation = $entityContributions->first(fn (Contribution $contribution) => $contribution->kind->is(ContributionKind::Create));

        if ($creation !== null) {
            $usedBecause = $this->usedBecause($entity);

            return match (true) {
                $isTrashed => ['entity' => null, 'notes' => ['' => 'already deleted']] + $step,
                $usedBecause !== null => ['entity' => null, 'notes' => ['' => 'kept, ' . $usedBecause]] + $step,
                default => ['delete' => true, 'revertsContributionID' => $creation->id] + $step,
            };
        }

        if ($entityContributions->last()->kind->is(ContributionKind::Delete)) {
            return $isTrashed
                ? ['restore' => true] + $step
                : ['entity' => null, 'notes' => ['' => 'restored since']] + $step;
        }

        $runChanges = $entityContributions->flatMap(fn (Contribution $contribution) => $contribution->fieldChanges)
            ->sortBy('id')
            ->groupBy('field');

        if ($runChanges->isEmpty()) {
            return ['entity' => null] + $step;
        }

        $appliedChanges = ContributionChange::where('model_type', '=', $firstContribution->model_type)
            ->where('model_id', '=', $firstContribution->model_id)
            ->whereIn('field', $runChanges->keys()->all())
            ->where('status', '=', ChangeStatus::Applied)
            ->where('id', '>=', $runChanges->flatten()->min('id'))
            ->get(['id', 'field'])
            ->groupBy('field');

        foreach ($runChanges as $key => $changes) {
            $field = $entity::contributionField($key);

            if ($field === null) {
                $step['notes'][$key] = 'left alone, no longer a field';
                continue;
            }

            if ($appliedChanges->get($key, collect())->pluck('id')->diff($changes->pluck('id'))->isNotEmpty()) {
                $step['notes'][$key] = 'left alone, changed since';
                continue;
            }

            $currentValue = $field->normalize($entity->contributionValue($key));

            if (!$contributionService->isSameValue($currentValue, $field->normalize($changes->last()->new_value))) {
                $step['notes'][$key] = 'left alone, changed outside history';
                continue;
            }

            $previousValue = $changes->first()->old_value;

            if ($field->isEmpty($previousValue)) {
                $step['notes'][$key] = 'left alone, it was empty or unknown before';
                continue;
            }

            if (!$contributionService->isSameValue($currentValue, $field->normalize($previousValue))) {
                $step['fields'][$key] = [$currentValue, $previousValue];
            }
        }

        if (empty($step['fields'])) {
            $step['entity'] = null;
        }

        return $step;
    }

    /**
     * Why people need the entity the run created.
     *
     * @param Model $entity
     *
     * @return string|null
     */
    protected function usedBecause(Model $entity): ?string
    {
        $isEditedByPeople = Contribution::where('model_type', '=', $entity->getMorphClass())
            ->where('model_id', '=', $entity->getKey())
            ->whereNotNull('user_id')
            ->exists();

        if ($isEditedByPeople) {
            return 'people edited it';
        }

        $libraryCount = UserLibrary::where('trackable_type', '=', $entity->getMorphClass())
            ->where('trackable_id', '=', $entity->getKey())
            ->count();

        return $libraryCount > 0 ? 'in ' . $libraryCount . ' ' . str('library')->plural($libraryCount) : null;
    }

    /**
     * Print what undoing the run does.
     *
     * @param Collection $steps
     *
     * @return void
     */
    protected function printSteps(Collection $steps): void
    {
        foreach ($steps as $step) {
            if ($step['delete']) {
                $this->line($step['label'] . ': delete, the run added it');
            } else if ($step['restore']) {
                $this->line($step['label'] . ': restore, the run deleted it');
            }

            foreach ($step['fields'] as $key => [$currentValue, $previousValue]) {
                $this->line($step['label'] . ' ' . $key . ': ' . json_encode($currentValue, JSON_UNESCAPED_UNICODE) . ' → ' . json_encode($previousValue, JSON_UNESCAPED_UNICODE));
            }

            foreach ($step['notes'] as $key => $note) {
                $this->line(trim($step['label'] . ' ' . $key) . ': ' . $note);
            }
        }

        $this->info($steps->where('delete', true)->count() . ' to delete, ' . $steps->where('restore', true)->count() . ' to restore, ' . $steps->sum(fn (array $step) => count($step['fields'])) . ' field(s) to change back, ' . $steps->sum(fn (array $step) => count($step['notes'])) . ' left alone.');
    }

    /**
     * Redo what an undo saved in a snapshot file.
     *
     * @param string              $snapshotFile
     * @param bool                $isDryRun
     * @param ContributionService $contributionService
     *
     * @return int
     * @throws JsonException
     */
    protected function redo(string $snapshotFile, bool $isDryRun, ContributionService $contributionService): int
    {
        if (!is_file($snapshotFile)) {
            $this->error("Snapshot file $snapshotFile not found.");
            return Command::FAILURE;
        }

        $snapshot = json_decode(File::get($snapshotFile), true, flags: JSON_THROW_ON_ERROR);
        $run = ImportRun::find($snapshot['run']);

        if ($run === null || $run->status->isNot(ImportRunStatus::Undone)) {
            $this->error('Run ' . $snapshot['run'] . ' isn’t undone.');
            return Command::FAILURE;
        }

        foreach ($snapshot['steps'] as $step) {
            $modelClass = Relation::getMorphedModel($step['model_type']) ?? $step['model_type'];
            $entity = $modelClass::withoutGlobalScopes()->find($step['model_id']);
            $label = class_basename($modelClass) . ' ' . $step['model_id'];

            if ($entity === null) {
                $this->line($label . ': no longer exists');
                continue;
            }

            $isTrashed = method_exists($entity, 'trashed') && $entity->trashed();

            try {
                if ($step['delete']) {
                    $this->line($label . ': ' . ($isTrashed ? 'restore' : 'left alone, restored since'));

                    if (!$isDryRun && $isTrashed) {
                        $contributionService->restoreForRun($entity, $run);
                    }
                } else if ($step['restore']) {
                    $this->line($label . ': ' . ($isTrashed ? 'left alone, deleted since' : 'delete'));

                    if (!$isDryRun && !$isTrashed) {
                        $contributionService->deleteForRun($entity, $run);
                    }
                } else {
                    foreach ($step['fields'] as $key => [$runValue, $previousValue]) {
                        $this->line($label . ' ' . $key . ': ' . json_encode($previousValue, JSON_UNESCAPED_UNICODE) . ' → ' . json_encode($runValue, JSON_UNESCAPED_UNICODE));
                    }

                    if (!$isDryRun) {
                        $values = array_map(fn (array $value) => [$value[1], $value[0]], $step['fields']);

                        foreach ($contributionService->setFieldsForRun($entity, $values, $run, ContributionKind::Update) as $key) {
                            $this->line($label . ' ' . $key . ': left alone, changed since the undo');
                        }
                    }
                }
            } catch (Throwable $throwable) {
                $this->error($label . ': not redone. ' . $throwable->getMessage());
            }
        }

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: run ' . $run->id . ' left undone.');
            return Command::SUCCESS;
        }

        $run->update(['status' => ImportRunStatus::Finished]);
        $this->info('Run ' . $run->id . ' redone.');

        return Command::SUCCESS;
    }
}
