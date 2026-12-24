<?php

namespace App\Console\Commands\Fixers;

use App\Models\Achievement;
use App\Models\User;
use App\Models\UserAchievement;
use App\Services\AchievementService;
use DB;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use JsonException;

class UnearnedAchievements extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:unearned_achievements
                            {--dry-run : List what would be taken back without removing it}
                            {--revert= : Restore the grants saved in a snapshot file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Takes back Marathoner and Trendsetter from the users who don’t meet the rule.';

    /**
     * The codes of the achievements to check.
     *
     * @var string[]
     */
    private const array CODES = ['marathoner', 'trendsetter'];

    /**
     * The number of grants checked at a time.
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

        $snapshotFile = storage_path('app/unearned-achievements/' . now()->format('Y-m-d-His') . '.jsonl');
        $removedCount = 0;

        $achievements = Achievement::withoutGlobalScopes()
            ->whereIn('code', self::CODES)
            ->get();

        foreach ($achievements as $achievement) {
            DB::table(UserAchievement::TABLE_NAME)
                ->where('achievement_id', '=', $achievement->id)
                ->chunkById(self::CHUNK_SIZE, function (Collection $grants) use ($achievement, $achievementService, $isDryRun, $snapshotFile, &$removedCount) {
                    $qualifyingUserIDs = $achievementService->qualifyingUserIDs($achievement, $grants->pluck('user_id'));
                    $unearnedGrants = $grants->whereNotIn('user_id', $qualifyingUserIDs);

                    if ($unearnedGrants->isEmpty()) {
                        return;
                    }

                    $this->list($achievement, $unearnedGrants);
                    $removedCount += $isDryRun ? $unearnedGrants->count() : $this->remove($unearnedGrants, $snapshotFile);
                });
        }

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: ' . $removedCount . ' grant(s) would be taken back. Nothing removed.');
            return Command::SUCCESS;
        }

        if ($removedCount === 0) {
            $this->info('Every grant meets its rule.');
            return Command::SUCCESS;
        }

        $this->info($removedCount . ' grant(s) taken back. Nobody was notified.');
        $this->info('Saved what changed to ' . $snapshotFile);
        $this->info('Undo with: php artisan fix:unearned_achievements --revert=' . $snapshotFile);

        return Command::SUCCESS;
    }

    /**
     * Lists the given grants.
     *
     * @param Achievement $achievement
     * @param Collection  $grants
     *
     * @return void
     */
    private function list(Achievement $achievement, Collection $grants): void
    {
        $usernames = User::withoutGlobalScopes()
            ->whereIn('id', $grants->pluck('user_id'))
            ->pluck('username', 'id');

        foreach ($grants as $grant) {
            $this->line($achievement->name . ': ' . $usernames->get($grant->user_id) . ' (' . $grant->user_id . ')');
        }
    }

    /**
     * Saves the given grants to the snapshot file and removes them.
     *
     * @param Collection $grants
     * @param string     $snapshotFile
     *
     * @return int
     * @throws JsonException
     */
    private function remove(Collection $grants, string $snapshotFile): int
    {
        $lines = $grants->map(fn (object $grant) => json_encode($grant, JSON_THROW_ON_ERROR) . PHP_EOL);

        File::ensureDirectoryExists(dirname($snapshotFile));
        File::append($snapshotFile, $lines->implode(''));

        return DB::table(UserAchievement::TABLE_NAME)
            ->whereIn('id', $grants->pluck('id'))
            ->delete();
    }

    /**
     * Restores the grants saved in a snapshot file.
     *
     * @param string $snapshotFile
     * @param bool   $isDryRun
     *
     * @return int
     * @throws JsonException
     */
    private function revert(string $snapshotFile, bool $isDryRun): int
    {
        if (!is_file($snapshotFile)) {
            $this->error("Snapshot file $snapshotFile not found.");
            return Command::FAILURE;
        }

        $grants = File::lines($snapshotFile)
            ->filter()
            ->map(fn (string $line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR));

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: ' . $grants->count() . ' grant(s) would be restored. Nothing changed.');
            return Command::SUCCESS;
        }

        $restoredCount = DB::transaction(fn () => $grants
            ->chunk(self::CHUNK_SIZE)
            ->sum(fn ($chunk) => DB::table(UserAchievement::TABLE_NAME)->insertOrIgnore($chunk->values()->all())));

        $this->info($restoredCount . ' grant(s) restored.');

        return Command::SUCCESS;
    }
}
