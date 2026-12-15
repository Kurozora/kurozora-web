<?php

namespace App\Console\Commands\Fixers;

use App\Enums\ChangeStatus;
use App\Enums\ContributionKind;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Models\FieldLock;
use App\Services\ContributionService;
use DB;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\File;
use JsonException;
use Laravel\Telescope\Telescope;
use Pulse;

class ContributionWhitespace extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:contribution_whitespace {--dry-run : List what would be removed without removing it} {--revert= : Restore the rows saved in a snapshot file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove recorded changes that only changed line breaks or surrounding spaces, and the importer locks they added.';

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
            return $this->revert($this->option('revert'), $isDryRun);
        }

        Pulse::stopRecording();
        Telescope::stopRecording();

        $changeIDs = [];

        ContributionChange::select(['id', 'model_type', 'field', 'old_value', 'new_value'])
            ->chunkById(2000, function (Collection $changes) use ($contributionService, &$changeIDs) {
                foreach ($changes as $change) {
                    $modelClass = Relation::getMorphedModel($change->model_type) ?? $change->model_type;
                    $field = method_exists($modelClass, 'contributionField') ? $modelClass::contributionField($change->field) : null;

                    if ($field !== null && $contributionService->isSameValue($field->normalize($change->old_value), $field->normalize($change->new_value))) {
                        $changeIDs[] = $change->id;
                    }
                }
            });

        if (empty($changeIDs)) {
            $this->info('No recorded change is whitespace only.');
            $this->resumeRecording();
            return Command::SUCCESS;
        }

        $changes = ContributionChange::whereKey($changeIDs)->get();
        $locks = FieldLock::whereIn('contribution_change_id', $changeIDs)->get();
        $emptiedContributions = Contribution::whereKey($changes->pluck('contribution_id')->unique()->values())
            ->where('kind', '=', ContributionKind::Update)
            ->whereDoesntHave('fieldChanges', function ($query) use ($changeIDs) {
                $query->whereNotIn('id', $changeIDs);
            })
            ->get();
        $laterChangeIDsByLock = $locks->mapWithKeys(fn (FieldLock $lock) => [$lock->id => $this->laterPersonChangeID($lock, $changeIDs)]);

        foreach ($changes as $change) {
            $this->line(class_basename($change->model_type) . ' ' . $change->model_id . ' ' . $change->field . ': change ' . $change->id . ' of contribution ' . $change->contribution_id . ' removed');
        }

        foreach ($locks as $lock) {
            $laterChangeID = $laterChangeIDsByLock[$lock->id];

            $this->line(class_basename($lock->model_type) . ' ' . $lock->model_id . ' ' . $lock->field . ': lock ' . $lock->id . ($laterChangeID === null ? ' removed' : ' kept for the later change ' . $laterChangeID));
        }

        foreach ($emptiedContributions as $contribution) {
            $this->line('Contribution ' . $contribution->id . ' removed, since no changes are left in it');
        }

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: nothing removed.');
            $this->resumeRecording();
            return Command::SUCCESS;
        }

        $snapshotFile = storage_path('app/contribution-whitespace/' . now()->format('Y-m-d-His') . '.json');
        File::ensureDirectoryExists(dirname($snapshotFile));
        File::put($snapshotFile, json_encode([
            'contributions' => $emptiedContributions->map(fn (Contribution $contribution) => $contribution->getAttributes())->values()->all(),
            'changes' => $changes->map(fn (ContributionChange $change) => $change->getAttributes())->values()->all(),
            'locks' => $locks->map(fn (FieldLock $lock) => $lock->getAttributes())->values()->all(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        DB::transaction(function () use ($laterChangeIDsByLock, $changeIDs, $emptiedContributions) {
            foreach ($laterChangeIDsByLock as $lockID => $laterChangeID) {
                if ($laterChangeID === null) {
                    FieldLock::whereKey($lockID)->delete();
                } else {
                    FieldLock::whereKey($lockID)->update(['contribution_change_id' => $laterChangeID]);
                }
            }

            ContributionChange::whereKey($changeIDs)->delete();
            Contribution::whereKey($emptiedContributions->modelKeys())->delete();
        });

        $this->info('Removed ' . count($changeIDs) . ' change(s), ' . $laterChangeIDsByLock->filter(fn (?int $laterChangeID) => $laterChangeID === null)->count() . ' lock(s) and ' . $emptiedContributions->count() . ' contribution(s).');
        $this->info('Saved the removed rows to ' . $snapshotFile);
        $this->info('Undo with: php artisan fix:contribution_whitespace --revert=' . $snapshotFile);

        $this->resumeRecording();

        return Command::SUCCESS;
    }

    /**
     * The latest change a person applied to the locked field after the lock's own change.
     *
     * @param FieldLock $lock
     * @param array     $removedChangeIDs
     *
     * @return int|null
     */
    protected function laterPersonChangeID(FieldLock $lock, array $removedChangeIDs): ?int
    {
        $changeID = ContributionChange::where('model_type', '=', $lock->model_type)
            ->where('model_id', '=', $lock->model_id)
            ->where('field', '=', $lock->field)
            ->where('status', '=', ChangeStatus::Applied)
            ->where('id', '>', $lock->contribution_change_id)
            ->whereNotIn('id', $removedChangeIDs)
            ->whereHas('contribution', function ($query) {
                $query->whereNotNull('user_id')
                    ->whereNull('import_run_id');
            })
            ->max('id');

        return $changeID === null ? null : (int) $changeID;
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

        $snapshot = json_decode(File::get($snapshotFile), true, flags: JSON_THROW_ON_ERROR);

        $this->line('Restores ' . count($snapshot['changes']) . ' change(s), ' . count($snapshot['locks']) . ' lock(s) and ' . count($snapshot['contributions']) . ' contribution(s).');

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: nothing restored.');
            return Command::SUCCESS;
        }

        DB::transaction(function () use ($snapshot) {
            if (!empty($snapshot['contributions'])) {
                Contribution::insertOrIgnore($snapshot['contributions']);
            }

            ContributionChange::insertOrIgnore($snapshot['changes']);

            if (!empty($snapshot['locks'])) {
                FieldLock::upsert($snapshot['locks'], ['id'], ['contribution_change_id']);
            }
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
