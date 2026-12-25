<?php

namespace App\Console\Commands\Calculators;

use App\Models\User;
use App\Models\UserWatchedEpisode;
use App\Services\ReputationService;
use Closure;
use DB;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Laravel\Telescope\Telescope;
use Pulse;
use Symfony\Component\Console\Helper\ProgressBar;

class CalculateUserReputation extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'calculate:user_reputation
                            {id? : the id(s) of the user}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Calculates the given user’s reputation.';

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
        $userIDs = $this->argument('id');

        if (empty($userIDs)) {
            // Get users that had a session or token activity within the last 7 days
            $createdAt = now()->startOfDay()->subDays(7);
            $userQuery = User::select([User::TABLE_NAME . '.id', User::TABLE_NAME . '.view_count'])
                ->where(function ($query) use ($createdAt) {
                    $query->where('created_at', '>=', $createdAt)
                        ->orWhereRelation('sessions', 'last_activity', '>=', $createdAt->timestamp)
                        ->orWhereRelation('tokens', 'last_used_at', '>=', $createdAt);
                });
            $count = $userQuery->count();

            // Track progress
            $bar = $this->output->createProgressBar($count);

            // Calculate reputation
            $userQuery->groupBy([User::TABLE_NAME . '.id', User::TABLE_NAME . '.view_count'])
                ->withCount([
                    'libraryCompleted',
                    'libraryInProgress',
                    'libraryPlanning',
                    'libraryDropped',
                    'userWatchedEpisodes' => function ($query) {
                        $query->completed()
                            ->select(DB::raw('COUNT(DISTINCT ' . UserWatchedEpisode::TABLE_NAME . '.episode_id)'));
                    },
                    'userRewatchedEpisodes' => function ($query) {
                        $query->select(DB::raw('COUNT(DISTINCT ' . UserWatchedEpisode::TABLE_NAME . '.episode_id)'));
                    },
                    'library',
                    'feedMessages',
                    'resharesReceived',
                    'repliesReceived',
                    'heartsReceived',
                    'mediaRatingsWithoutDescription',
                    'mediaRatingsWithDescription',
                    'reviewsFoundHelpful',
                    'reviewsFoundUnhelpful',
                    'reviewsElevated',
                    'followers',
                    'blockedBy',
                ])
                ->chunkById($chunkSize, $this->chunkById($bar), 'id');
        } else {
            $userIDs = is_array($userIDs) ? $userIDs : explode(',', $userIDs);

            // Track progress
            $bar = $this->output->createProgressBar(count($userIDs));

            // Calculate reputation
            User::select([User::TABLE_NAME . '.id', User::TABLE_NAME . '.view_count'])
                ->whereIn('id', $userIDs)
                ->groupBy([User::TABLE_NAME . '.id', User::TABLE_NAME . '.view_count'])
                ->withCount([
                    'libraryCompleted',
                    'libraryInProgress',
                    'libraryPlanning',
                    'libraryDropped',
                    'userWatchedEpisodes' => function ($query) {
                        $query->completed()
                            ->select(DB::raw('COUNT(DISTINCT ' . UserWatchedEpisode::TABLE_NAME . '.episode_id)'));
                    },
                    'userRewatchedEpisodes' => function ($query) {
                        $query->select(DB::raw('COUNT(DISTINCT ' . UserWatchedEpisode::TABLE_NAME . '.episode_id)'));
                    },
                    'library',
                    'feedMessages',
                    'resharesReceived',
                    'repliesReceived',
                    'heartsReceived',
                    'mediaRatingsWithoutDescription',
                    'mediaRatingsWithDescription',
                    'reviewsFoundHelpful',
                    'reviewsFoundUnhelpful',
                    'reviewsElevated',
                    'followers',
                    'blockedBy',
                ])
                ->chunkById($chunkSize, $this->chunkById($bar), 'id');
        }

        Pulse::startRecording();
        Telescope::startRecording();

        return Command::SUCCESS;
    }

    /**
     * Chunk by ID and calculate reputation for each user.
     *
     * @param ProgressBar $bar
     *
     * @return Closure
     */
    private function chunkById(ProgressBar $bar): Closure
    {
        return function (Collection $users) use ($bar) {
            DB::transaction(function () use ($bar, $users) {
                $reputationByUserId = [];
                $reputationService = app(ReputationService::class);
                $readChapterCounts = $reputationService->readChapterCounts($users->pluck('id')->all());

                foreach ($users as $user) {
                    $user->setAttribute('user_read_chapters_count', $readChapterCounts[$user->id] ?? 0);
                    $score = $reputationService->calculate($user);

                    $reputationByUserId[(int) $user->id] = (int) round($score);
                    $bar->advance();
                }

                if (empty($reputationByUserId)) {
                    return;
                }

                $cases = '';
                foreach ($reputationByUserId as $userId => $reputation) {
                    $cases .= sprintf(' WHEN %d THEN %d', $userId, $reputation);
                }

                User::withoutGlobalScopes()
                    ->whereIn('id', array_keys($reputationByUserId))
                    ->update(['reputation_count' => DB::raw('CASE id' . $cases . ' END')]);
            });
        };
    }
}
