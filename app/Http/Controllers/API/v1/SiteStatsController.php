<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\EpisodeFillerKind;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Services\AppleRootCertificateService;
use App\Services\Presence\PresenceTracker;
use App\Services\SiteStatsService;
use Illuminate\Http\JsonResponse;

class SiteStatsController extends Controller
{
    /**
     * Returns the numbers behind Kurozora, with the owner's insights for the owner.
     *
     * @param SiteStatsService            $siteStatsService
     * @param PresenceTracker             $presenceTracker
     * @param AppleRootCertificateService $appleRootCertificateService
     *
     * @return JsonResponse
     */
    public function index(SiteStatsService $siteStatsService, PresenceTracker $presenceTracker, AppleRootCertificateService $appleRootCertificateService): JsonResponse
    {
        $isOwner = auth()->user()?->isSuperAdmin() ?? false;
        $kindNames = $siteStatsService->kindNames();
        $monthLabels = $siteStatsService->monthLabels();
        $community = $siteStatsService->community();
        $dayLabels = $siteStatsService->dayLabels($community['daily']);
        $points = fn (array $values, array $labels) => collect($values)
            ->map(fn (int $value, string $key) => ['label' => $labels[$key] ?? $key, 'value' => $value])
            ->values()
            ->all();
        $accounts = $isOwner ? $siteStatsService->accounts() : null;

        return JSONResult::success([
            'data' => [[
                'id' => 'kurozora',
                'type' => 'site-stats',
                'attributes' => [
                    'catalog' => collect($siteStatsService->catalogTotals())
                        ->map(fn (array $counts, string $kind) => ['kind' => $kind, 'name' => $kindNames[$kind] ?? $kind, 'total' => $counts['total'], 'recent' => $counts['recent']])
                        ->values(),
                    'monthlyAdditions' => collect($siteStatsService->monthlyAdditions())
                        ->map(fn (array $values, string $kind) => ['kind' => $kind, 'name' => $kindNames[$kind] ?? $kind, 'points' => $points($values, $monthLabels)])
                        ->values(),
                    'matureShares' => collect($siteStatsService->matureShares())
                        ->map(fn (array $counts, string $kind) => ['kind' => $kind, 'name' => $kindNames[$kind] ?? $kind, 'total' => $counts['total'], 'mature' => $counts['mature']])
                        ->values(),
                    'episodesByStory' => collect($siteStatsService->fillerSplit())
                        ->map(fn (int $count, int $kind) => ['name' => EpisodeFillerKind::getDescription($kind), 'value' => $count])
                        ->values(),
                    'community' => [
                        'total' => $community['total'],
                        'recent' => $community['recent'],
                        'views' => $community['views'],
                        'newUsers' => $points($community['daily'], $dayLabels),
                    ],
                    'accounts' => $accounts === null ? null : [
                        'pro' => $accounts['pro'],
                        'subscribed' => $accounts['subscribed'],
                        'unconfirmed' => $accounts['unconfirmed'],
                        'plans' => collect($accounts['plans'])
                            ->sortKeys()
                            ->map(fn (int $count, string $name) => ['name' => $name, 'value' => $count])
                            ->values(),
                    ],
                    'online' => $isOwner ? $this->onlineCounts($presenceTracker) : null,
                    'rootCertificates' => $isOwner ? $this->rootCertificates($appleRootCertificateService) : null,
                ],
            ]],
        ]);
    }

    /**
     * Returns the number of people on the website and in the apps right now.
     *
     * @param PresenceTracker $presenceTracker
     *
     * @return JsonResponse
     */
    public function online(PresenceTracker $presenceTracker): JsonResponse
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        return JSONResult::success([
            'data' => [[
                'id' => 'kurozora',
                'type' => 'online-counts',
                'attributes' => $this->onlineCounts($presenceTracker),
            ]],
        ]);
    }

    /**
     * Checks the pinned Apple root certificates again and returns their state.
     *
     * @param AppleRootCertificateService $appleRootCertificateService
     *
     * @return JsonResponse
     */
    public function refreshRootCertificates(AppleRootCertificateService $appleRootCertificateService): JsonResponse
    {
        abort_unless(auth()->user()?->isSuperAdmin() && auth()->user()->can('manage-store'), 403);

        $appleRootCertificateService->refresh();

        return JSONResult::success([
            'data' => [[
                'id' => 'kurozora',
                'type' => 'root-certificates',
                'attributes' => $this->rootCertificates($appleRootCertificateService),
            ]],
        ]);
    }

    /**
     * The number of people online by place.
     *
     * @param PresenceTracker $presenceTracker
     *
     * @return array
     */
    private function onlineCounts(PresenceTracker $presenceTracker): array
    {
        $counts = $presenceTracker->counts();

        return [
            'websiteSignedIn' => (int) $counts['web']['signed_in'],
            'websiteGuests' => (int) $counts['web']['guests'],
            'appsSignedIn' => (int) $counts['api']['signed_in'],
            'appsGuests' => (int) $counts['api']['guests'],
        ];
    }

    /**
     * The state of the pinned Apple root certificates.
     *
     * @param AppleRootCertificateService $appleRootCertificateService
     *
     * @return array
     */
    private function rootCertificates(AppleRootCertificateService $appleRootCertificateService): array
    {
        $status = $appleRootCertificateService->status();

        return [
            'state' => $status['state'],
            'title' => $status['title'],
            'checkedAt' => $status['checkedAt']?->timestamp,
            'files' => $status['files'],
        ];
    }
}
