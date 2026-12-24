<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Resources\AchievementResource;
use App\Models\Achievement;
use App\Models\Anime;
use App\Models\User;
use App\Models\UserAchievement;
use App\Services\AchievementService;
use Illuminate\Http\JsonResponse;

class AchievementController extends Controller
{
    /**
     * Returns a list of the user's achievements.
     *
     * @param GetPaginatedRequest $request
     * @param User                       $user
     *
     * @return JsonResponse
     */
    public function index(GetPaginatedRequest $request, User $user): JsonResponse
    {
        $data = $request->validated();

        $achievements = Achievement::achievedByUser($user)
            ->with('media')
            ->orderBy('is_achieved', 'desc')
            ->orderBy(UserAchievement::TABLE_NAME . '.created_at')
            ->orderBy(Achievement::TABLE_NAME . '.name')
            ->orderBy(Achievement::TABLE_NAME . '.id')
            ->cursorPaginate($data['limit'] ?? 25);

        $this->attachMetricProgress($user, $achievements->getCollection());

        $nextPageURL = str_replace($request->root(), '', $achievements->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => AchievementResource::collection($achievements),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Returns a single achievement of the user.
     *
     * @param User        $user
     * @param Achievement $achievement
     *
     * @return JsonResponse
     */
    public function show(User $user, Achievement $achievement): JsonResponse
    {
        $achievement = Achievement::achievedByUser($user)
            ->with('media')
            ->where(Achievement::TABLE_NAME . '.id', $achievement->id)
            ->firstOrFail();

        $this->attachMetricProgress($user, [$achievement]);

        return JSONResult::success([
            'data' => new AchievementResource($achievement),
        ]);
    }

    /**
     * Reports that the user shook their device while viewing the anime.
     *
     * @param Anime $anime
     *
     * @return JsonResponse
     */
    public function shake(Anime $anime): JsonResponse
    {
        $unlocked = app(AchievementService::class)
            ->grantForTrackable(auth()->user(), $anime);

        return JSONResult::success([
            'data' => ['unlocked' => $unlocked],
        ]);
    }

    /**
     * Sets each achievement's current progress value for its metric.
     *
     * @param User                   $user
     * @param iterable<Achievement>  $achievements
     *
     * @return void
     */
    private function attachMetricProgress(User $user, iterable $achievements): void
    {
        $achievementService = app(AchievementService::class);

        $metricValues = collect($achievements)
            ->pluck('metric')
            ->filter()
            ->unique()
            ->mapWithKeys(fn (string $metric) => [
                $metric => $achievementService->currentMetricValue($user, $metric),
            ]);

        foreach ($achievements as $achievement) {
            $achievement->current_metric_value = $achievement->metric !== null
                ? ($metricValues[$achievement->metric] ?? null)
                : null;
        }
    }
}
