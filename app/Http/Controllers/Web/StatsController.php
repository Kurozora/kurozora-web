<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AppleRootCertificateService;
use App\Services\Presence\PresenceTracker;
use App\Services\SiteStatsService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class StatsController extends Controller
{
    /**
     * Show the numbers behind Kurozora.
     *
     * @param SiteStatsService            $siteStatsService
     * @param PresenceTracker             $presenceTracker
     * @param AppleRootCertificateService $appleRootCertificateService
     *
     * @return Application|Factory|View
     */
    public function index(SiteStatsService $siteStatsService, PresenceTracker $presenceTracker, AppleRootCertificateService $appleRootCertificateService): Application|Factory|View
    {
        $isOwner = auth()->user()?->isSuperAdmin() ?? false;
        $community = $siteStatsService->community();

        return view('stats.index', [
            'kindNames' => $siteStatsService->kindNames(),
            'catalogTotals' => $siteStatsService->catalogTotals(),
            'monthlyAdditions' => $siteStatsService->monthlyAdditions(),
            'monthLabels' => $siteStatsService->monthLabels(),
            'matureShares' => $siteStatsService->matureShares(),
            'fillerSplit' => $siteStatsService->fillerSplit(),
            'community' => $community,
            'dayLabels' => $siteStatsService->dayLabels($community['daily']),
            'accounts' => $isOwner ? $siteStatsService->accounts() : null,
            'onlineCounts' => $isOwner ? $presenceTracker->counts() : null,
            'rootCertificates' => $isOwner ? $appleRootCertificateService->status() : null,
        ]);
    }

    /**
     * The number of people on the website and in the apps right now.
     *
     * @param PresenceTracker $presenceTracker
     *
     * @return JsonResponse
     */
    public function online(PresenceTracker $presenceTracker): JsonResponse
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        return response()->json($presenceTracker->counts());
    }
}
