<?php

namespace App\Console\Commands\Fixers;

use App\Models\Achievement;
use App\Models\User;
use App\Models\UserAchievement;
use App\Services\AchievementService;
use DB;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\LazyCollection;
use JsonException;
use Laravel\Telescope\Telescope;
use Pulse;

class AchievementBackfill extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:achievement_backfill
                            {--dry-run : List who would be granted without granting them}
                            {--revert= : Take back the grants saved in a snapshot file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Grants every metric or one-off achievement to the users who already qualify for it, without notifying them.';

    /**
     * The number of users checked at a time.
     *
     * @var int
     */
    private const int CHUNK_SIZE = 500;

    /**
     * Execute the console command.
     *
     * @param AchievementService $achievementService
     *
     * @return int
     * @throws JsonException
     */
    public function handle(AchievementService $achievementService): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        if ($this->option('revert') !== null) {
            return $this->revert($this->option('revert'), $isDryRun);
        }

        $achievements = $this->achievements();

        if ($achievements->isEmpty()) {
            $this->warn('No achievement is set up to grant yet.');
            return Command::SUCCESS;
        }

        Pulse::stopRecording();
        Telescope::stopRecording();

        $snapshotFile = storage_path('app/achievement-backfill/' . now()->format('Y-m-d-His') . '.jsonl');
        File::ensureDirectoryExists(dirname($snapshotFile));
        $grantedCount = 0;

        User::query()
            ->withoutGlobalScopes()
            ->select(['id', 'uuid', 'username', 'timezone', 'subscribed_at', 'created_at'])
            ->chunkById(self::CHUNK_SIZE, function (Collection $users) use ($achievements, $achievementService, $isDryRun, $snapshotFile, &$grantedCount) {
                $grantedCount += $this->backfill($users, $achievements, $achievementService, $isDryRun, $snapshotFile);
            });

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: nothing granted.');
            $this->resumeRecording();
            return Command::SUCCESS;
        }

        if ($grantedCount === 0) {
            $this->info('Nobody qualified for a new achievement.');
            $this->resumeRecording();
            return Command::SUCCESS;
        }

        $this->info($grantedCount . ' achievement(s) granted. Nobody was notified.');
        $this->info('Saved what changed to ' . $snapshotFile);
        $this->info('Undo the grants with: php artisan fix:achievement_backfill --revert=' . $snapshotFile);
        $this->resumeRecording();

        return Command::SUCCESS;
    }

    /**
     * Grants the achievements to the given users who newly qualify.
     *
     * @param Collection         $users
     * @param Collection         $achievements
     * @param AchievementService $achievementService
     * @param bool               $isDryRun
     * @param string             $snapshotFile
     *
     * @return int
     * @throws JsonException
     */
    private function backfill(Collection $users, Collection $achievements, AchievementService $achievementService, bool $isDryRun, string $snapshotFile): int
    {
        $users = $users->keyBy('id');
        $userIDs = $users->keys();
        $earned = DB::table(UserAchievement::TABLE_NAME)
            ->whereIn('user_id', $userIDs)
            ->get(['user_id', 'achievement_id'])
            ->groupBy('achievement_id')
            ->map(fn ($rows) => $rows->pluck('user_id'));
        $grantedCount = 0;

        foreach ($achievements as $achievement) {
            $unearnedIDs = $userIDs->diff($earned->get($achievement->id, []))->values();

            foreach ($achievementService->qualifyingUserIDs($achievement, $unearnedIDs) as $userID) {
                $user = $users->get($userID);
                $this->line($achievement->name . ': ' . $user->username . ' (' . $user->id . ')');

                if ($isDryRun) {
                    continue;
                }

                $unlockedAt = $achievementService->inferredUnlockDate($achievement, $user);

                if (!$achievementService->grant($user, $achievement, isSilent: true, unlockedAt: $unlockedAt)) {
                    continue;
                }

                File::append($snapshotFile, json_encode(['user_id' => $user->id, 'achievement_id' => $achievement->id], JSON_THROW_ON_ERROR) . PHP_EOL);
                $grantedCount++;
            }
        }

        return $grantedCount;
    }

    /**
     * The achievements to backfill.
     *
     * @return Collection
     */
    private function achievements(): Collection
    {
        return Achievement::withoutGlobalScopes()
            ->where(fn ($query) => $query->whereNotNull('metric')->orWhereNotNull('code'))
            ->get();
    }

    /**
     * Take back the grants saved in a snapshot file.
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

        $granted = str_ends_with($snapshotFile, '.jsonl')
            ? File::lines($snapshotFile)->filter()->map(fn (string $line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR))
            : LazyCollection::make(json_decode(File::get($snapshotFile), true, flags: JSON_THROW_ON_ERROR));

        $this->line('Removes ' . $granted->count() . ' grant(s). The notifications already sent can’t be undone.');

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: nothing removed.');
            return Command::SUCCESS;
        }

        DB::transaction(function () use ($granted) {
            foreach ($granted as $row) {
                DB::table(UserAchievement::TABLE_NAME)
                    ->where('user_id', '=', $row['user_id'])
                    ->where('achievement_id', '=', $row['achievement_id'])
                    ->delete();
            }
        });

        $this->info('Removed.');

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
