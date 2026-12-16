<?php

namespace App\Console\Commands\Fixers;

use App\Models\MediaStaff;
use App\Models\RecapItem;
use App\Models\StaffRole;
use DB;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use JsonException;
use Laravel\Telescope\Telescope;
use Pulse;
use RuntimeException;
use Throwable;

class StaffRoles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:staff_roles
                            {--last-valid-id=182 : The ID of the last correctly named staff role}
                            {--dry-run : List every change without making it}
                            {--revert= : Restore the rows saved in a snapshot file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Merges staff roles split apart by the MyAnimeList scraper into their real roles';

    /**
     * The length MyAnimeList cuts long role names to.
     *
     * @var int
     */
    protected const int TRUNCATED_NAME_LENGTH = 30;

    /**
     * Execute the console command.
     *
     * @return int
     * @throws JsonException
     * @throws Throwable
     */
    public function handle(): int
    {
        Pulse::stopRecording();
        Telescope::stopRecording();

        try {
            $dryRun = (bool) $this->option('dry-run');

            return $this->option('revert') !== null
                ? $this->revert($this->option('revert'), $dryRun)
                : $this->fix((int) $this->option('last-valid-id'), $dryRun);
        } finally {
            Pulse::startRecording();
            Telescope::startRecording();
        }
    }

    /**
     * Moves the credits of every broken role to its real role and deletes the broken roles.
     *
     * @param int  $lastValidID
     * @param bool $dryRun
     *
     * @return int
     * @throws JsonException
     * @throws Throwable
     */
    protected function fix(int $lastValidID, bool $dryRun): int
    {
        $roles = StaffRole::orderBy('id')
            ->toBase()
            ->get();
        $roleNames = $roles->pluck('name', 'id');
        $validRoleIDsByName = $roles->where('id', '<=', $lastValidID)
            ->mapWithKeys(fn (object $role) => [mb_strtolower($role->name) => $role->id]);
        $brokenRoles = $roles->where('id', '>', $lastValidID)
            ->values();

        if ($brokenRoles->isEmpty()) {
            $this->info('No broken staff roles.');
            return Command::SUCCESS;
        }

        $targets = $brokenRoles->mapWithKeys(fn (object $role) => [$role->id => $this->realRoleID($role->name, $validRoleIDsByName)]);
        $credits = MediaStaff::withTrashed()
            ->whereIn('staff_role_id', $targets->keys())
            ->orderBy('id')
            ->toBase()
            ->get();
        $existingCredits = MediaStaff::withTrashed()
            ->whereIn('person_id', $credits->pluck('person_id')->unique())
            ->whereIn('staff_role_id', $targets->filter()->unique()->values())
            ->toBase()
            ->get(['model_type', 'model_id', 'person_id', 'staff_role_id'])
            ->mapWithKeys(fn (object $credit) => [$this->creditKey($credit, $credit->staff_role_id) => true])
            ->all();
        $updates = [];
        $removedCredits = collect();
        $creditRows = [];

        foreach ($credits as $credit) {
            $targetID = $targets[$credit->staff_role_id];
            $key = $targetID === null ? null : $this->creditKey($credit, $targetID);

            if ($targetID === null || isset($existingCredits[$key])) {
                $removedCredits->push($credit);
                $change = $targetID === null ? 'removed, fragment' : 'removed, already credited as ' . $roleNames[$targetID];
            } else {
                $existingCredits[$key] = true;
                $updates[$targetID][] = $credit->id;
                $change = 'moved to ' . $roleNames[$targetID];
            }

            $creditRows[] = [$credit->id, class_basename($credit->model_type) . ' ' . $credit->model_id, $credit->person_id, $roleNames[$credit->staff_role_id], $change];
        }

        $updatedCredits = $credits->whereNotIn('id', $removedCredits->pluck('id'))
            ->map(fn (object $credit) => ['id' => $credit->id, 'staff_role_id' => $credit->staff_role_id, 'updated_at' => $credit->updated_at])
            ->values();
        $recapItems = RecapItem::where('role_type', '=', StaffRole::class)
            ->whereIn('role_id', $targets->keys())
            ->toBase()
            ->get(['id', 'role_type', 'role_id']);

        $this->table(['ID', 'Broken role', 'Real role', 'Credits'], $brokenRoles->map(fn (object $role) => [
            $role->id,
            $role->name,
            $targets[$role->id] === null ? 'none, credits removed' : $roleNames[$targets[$role->id]],
            $credits->where('staff_role_id', '=', $role->id)->count(),
        ])->all());
        $this->table(['Credit', 'Title', 'Person', 'Broken role', 'Change'], $creditRows);
        $this->info('Credits moved: ' . $updatedCredits->count());
        $this->info('Credits removed: ' . $removedCredits->count());
        $this->info('Recap items repointed: ' . $recapItems->count());
        $this->info('Broken roles deleted: ' . $brokenRoles->count());

        if ($dryRun) {
            $this->warn('🧪 DRY-RUN: nothing was changed.');
            return Command::SUCCESS;
        }

        $snapshotFile = storage_path('app/fix-staff-roles/' . now()->format('Y-m-d-His') . '.json');
        File::ensureDirectoryExists(dirname($snapshotFile));
        File::put($snapshotFile, json_encode([
            'staff_roles' => $brokenRoles->all(),
            'updated_credits' => $updatedCredits->all(),
            'removed_credits' => $removedCredits->values()->all(),
            'recap_items' => $recapItems->all(),
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        DB::transaction(function () use ($targets, $updates, $removedCredits, $recapItems) {
            foreach ($removedCredits->pluck('id')->chunk(1000) as $creditIDs) {
                MediaStaff::withTrashed()
                    ->whereIn('id', $creditIDs->all())
                    ->forceDelete();
            }

            foreach ($updates as $targetID => $creditIDs) {
                MediaStaff::withTrashed()
                    ->whereIn('id', $creditIDs)
                    ->update(['staff_role_id' => $targetID]);
            }

            foreach ($recapItems as $recapItem) {
                $targetID = $targets[$recapItem->role_id];

                RecapItem::whereKey($recapItem->id)
                    ->toBase()
                    ->update($targetID === null ? ['role_type' => null, 'role_id' => null] : ['role_id' => $targetID]);
            }

            if (MediaStaff::withTrashed()->whereIn('staff_role_id', $targets->keys())->exists()) {
                throw new RuntimeException('Credits still use a broken role. Nothing was changed.');
            }

            StaffRole::whereIn('id', $targets->keys())
                ->delete();
        });

        $this->info('Saved the previous rows to ' . $snapshotFile);
        $this->info('Undo with: php artisan fix:staff_roles --revert=' . $snapshotFile);

        return Command::SUCCESS;
    }

    /**
     * Restores the rows saved in a snapshot file.
     *
     * @param string $snapshotFile
     * @param bool   $dryRun
     *
     * @return int
     * @throws JsonException
     * @throws Throwable
     */
    protected function revert(string $snapshotFile, bool $dryRun): int
    {
        if (!is_file($snapshotFile)) {
            $this->error("Snapshot file $snapshotFile not found.");
            return Command::FAILURE;
        }

        $snapshot = json_decode(File::get($snapshotFile), true, flags: JSON_THROW_ON_ERROR);

        $this->info('Broken roles restored: ' . count($snapshot['staff_roles']));
        $this->info('Credits moved back: ' . count($snapshot['updated_credits']));
        $this->info('Credits restored: ' . count($snapshot['removed_credits']));
        $this->info('Recap items repointed: ' . count($snapshot['recap_items']));

        if ($dryRun) {
            $this->warn('🧪 DRY-RUN: nothing was changed.');
            return Command::SUCCESS;
        }

        DB::transaction(function () use ($snapshot) {
            DB::table(StaffRole::TABLE_NAME)
                ->insert($snapshot['staff_roles']);

            foreach ($snapshot['updated_credits'] as $credit) {
                MediaStaff::withTrashed()
                    ->whereKey($credit['id'])
                    ->toBase()
                    ->update(['staff_role_id' => $credit['staff_role_id'], 'updated_at' => $credit['updated_at']]);
            }

            foreach (array_chunk($snapshot['removed_credits'], 1000) as $credits) {
                DB::table(MediaStaff::TABLE_NAME)
                    ->insert($credits);
            }

            foreach ($snapshot['recap_items'] as $recapItem) {
                RecapItem::whereKey($recapItem['id'])
                    ->toBase()
                    ->update(['role_type' => $recapItem['role_type'], 'role_id' => $recapItem['role_id']]);
            }
        });

        $this->info('Staff roles restored.');

        return Command::SUCCESS;
    }

    /**
     * The real role a broken role name belongs to.
     *
     * @param string     $name
     * @param Collection $validRoleIDsByName
     *
     * @return int|null
     */
    protected function realRoleID(string $name, Collection $validRoleIDsByName): ?int
    {
        $cleanName = str_contains($name, '(') ? strstr($name, '(', true) : $name;
        $cleanName = trim(preg_replace('/\s+/', ' ', str_replace([')', '"'], '', $cleanName)));
        $key = mb_strtolower($cleanName);

        if ($key === '') {
            return null;
        }

        if ($validRoleIDsByName->has($key)) {
            return $validRoleIDsByName[$key];
        }

        // MyAnimeList cuts long names short.
        if (mb_strlen($cleanName) === self::TRUNCATED_NAME_LENGTH) {
            $matches = $validRoleIDsByName->filter(fn (int $roleID, string $validName) => str_starts_with($validName, $key));

            if ($matches->count() === 1) {
                return $matches->first();
            }
        }

        // A real role followed by a note.
        $prefix = $validRoleIDsByName->keys()
            ->filter(fn (string $validName) => str_starts_with($key, $validName . ' '))
            ->sortByDesc(fn (string $validName) => mb_strlen($validName))
            ->first();

        return $prefix === null ? null : $validRoleIDsByName[$prefix];
    }

    /**
     * The key that identifies a credit with the given role.
     *
     * @param object $credit
     * @param int    $staffRoleID
     *
     * @return string
     */
    protected function creditKey(object $credit, int $staffRoleID): string
    {
        return $credit->model_type . ':' . $credit->model_id . ':' . $credit->person_id . ':' . $staffRoleID;
    }
}
