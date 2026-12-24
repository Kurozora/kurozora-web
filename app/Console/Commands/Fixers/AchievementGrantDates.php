<?php

namespace App\Console\Commands\Fixers;

use App\Models\Achievement;
use App\Models\User;
use App\Services\AchievementService;
use DB;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use JsonException;
use Laravel\Telescope\Telescope;
use Pulse;

class AchievementGrantDates extends Command
{
    /**
     * The most rows read from the database at once.
     *
     * @var int
     */
    const int CHUNK_SIZE = 200;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:achievement_grant_dates
                            {date : The calendar date the wrong grants were backfilled on, like 2026-12-23}
                            {--dry-run : List every correction without writing it}
                            {--revert= : Put back the dates saved in a snapshot file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Corrects achievement grant dates set to the day a backfill ran, to the day the condition was actually met.';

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

        $date = $this->argument('date');

        $achievements = Achievement::withoutGlobalScopes()
            ->whereIn('id', fn ($query) => $query
                ->select('achievement_id')
                ->from('user_achievements')
                ->whereDate('created_at', '=', $date)
                ->distinct())
            ->get();

        if ($achievements->isEmpty()) {
            $this->warn("No achievement was granted on $date.");
            return Command::SUCCESS;
        }

        Pulse::stopRecording();
        Telescope::stopRecording();

        $snapshotCorrections = [];
        $pendingUpdates = [];
        $uninferableCounts = [];

        foreach ($achievements as $achievement) {
            $grantedCount = DB::table('user_achievements')
                ->where('achievement_id', '=', $achievement->id)
                ->whereDate('created_at', '=', $date)
                ->count();

            $this->line($achievement->name . ': ' . $grantedCount . ' grant(s)');

            if ($achievement->code === 'newcomer') {
                // Already applied in one statement, only needed for the revert snapshot.
                $snapshotCorrections = array_merge($snapshotCorrections, $this->correctNewcomerDates($achievement->id, $date, $isDryRun));
                continue;
            }

            $uninferableCount = 0;

            DB::table('user_achievements')
                ->where('achievement_id', '=', $achievement->id)
                ->whereDate('created_at', '=', $date)
                ->orderBy('id')
                ->select(['id', 'user_id', 'created_at'])
                ->chunkById(self::CHUNK_SIZE, function (Collection $rows) use ($achievement, $achievementService, &$snapshotCorrections, &$pendingUpdates, &$uninferableCount) {
                    $users = User::withoutGlobalScopes()
                        ->whereIn('id', $rows->pluck('user_id'))
                        ->select(['id', 'uuid', 'timezone', 'subscribed_at', 'created_at'])
                        ->get()
                        ->keyBy('id');

                    foreach ($rows as $row) {
                        $user = $users->get($row->user_id);

                        if ($user === null) {
                            continue;
                        }

                        $inferredDate = $achievementService->inferredUnlockDate($achievement, $user);

                        if ($inferredDate === null) {
                            $uninferableCount++;
                            continue;
                        }

                        $correction = [
                            'id' => $row->id,
                            'old_created_at' => $row->created_at,
                            'new_created_at' => $inferredDate->toDateTimeString(),
                        ];

                        $snapshotCorrections[] = $correction;
                        $pendingUpdates[] = $correction;
                    }
                });

            if ($uninferableCount > 0) {
                $uninferableCounts[$achievement->name] = $uninferableCount;
            }
        }

        if (!empty($uninferableCounts)) {
            $this->warn('Left unchanged, no reliable history to infer a date from:');

            foreach ($uninferableCounts as $name => $count) {
                $this->warn('  ' . $name . ': ' . $count . ' grant(s)');
            }
        }

        if ($isDryRun || empty($snapshotCorrections)) {
            $this->warn('🧪 DRY-RUN: nothing corrected.');
            return Command::SUCCESS;
        }

        foreach (array_chunk($pendingUpdates, self::CHUNK_SIZE) as $batch) {
            DB::transaction(function () use ($batch) {
                foreach ($batch as $correction) {
                    DB::table('user_achievements')
                        ->where('id', '=', $correction['id'])
                        ->update([
                            'created_at' => $correction['new_created_at'],
                            'updated_at' => $correction['new_created_at'],
                        ]);
                }
            });
        }

        $snapshotFile = storage_path('app/achievement-grant-dates/' . now()->format('Y-m-d-His') . '.json');
        File::ensureDirectoryExists(dirname($snapshotFile));
        File::put($snapshotFile, json_encode($snapshotCorrections, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        $this->info(count($snapshotCorrections) . ' grant date(s) corrected.');
        $this->info('Saved what changed to ' . $snapshotFile);
        $this->info('Undo with: php artisan fix:achievement_grant_dates ' . $date . ' --revert=' . $snapshotFile);

        return Command::SUCCESS;
    }

    /**
     * Corrects every Newcomer grant date to the user's own signup date in one statement.
     *
     * @param int    $achievementID
     * @param string $date
     * @param bool   $isDryRun
     *
     * @return array
     */
    private function correctNewcomerDates(int $achievementID, string $date, bool $isDryRun): array
    {
        $corrections = DB::table('user_achievements')
            ->join('users', 'users.id', '=', 'user_achievements.user_id')
            ->where('user_achievements.achievement_id', '=', $achievementID)
            ->whereDate('user_achievements.created_at', '=', $date)
            ->select(['user_achievements.id as id', 'user_achievements.created_at as old_created_at', 'users.created_at as new_created_at'])
            ->get()
            ->map(fn (object $row) => [
                'id' => $row->id,
                'old_created_at' => $row->old_created_at,
                'new_created_at' => $row->new_created_at,
            ])
            ->all();

        if ($isDryRun) {
            return $corrections;
        }

        DB::statement(
            'UPDATE user_achievements
             JOIN users ON users.id = user_achievements.user_id
             SET user_achievements.created_at = users.created_at, user_achievements.updated_at = users.created_at
             WHERE user_achievements.achievement_id = ? AND DATE(user_achievements.created_at) = ?',
            [$achievementID, $date]
        );

        return $corrections;
    }

    /**
     * Put back the dates saved in a snapshot file.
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

        $corrections = json_decode(File::get($snapshotFile), true, flags: JSON_THROW_ON_ERROR);

        $this->line('Puts back ' . count($corrections) . ' grant date(s).');

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: nothing put back.');
            return Command::SUCCESS;
        }

        foreach (array_chunk($corrections, self::CHUNK_SIZE) as $batch) {
            DB::transaction(function () use ($batch) {
                foreach ($batch as $correction) {
                    DB::table('user_achievements')
                        ->where('id', '=', $correction['id'])
                        ->update([
                            'created_at' => $correction['old_created_at'],
                            'updated_at' => $correction['old_created_at'],
                        ]);
                }
            });
        }

        $this->info('Put back.');

        return Command::SUCCESS;
    }
}
