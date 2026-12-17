<?php

namespace App\Http\Controllers\Web;

use App\Console\Commands\Refreshers\AppStore\RefreshAppleRootCerts;
use App\Http\Controllers\Controller;
use App\Services\Presence\PresenceTracker;
use App\Services\SiteStatsService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class StatsController extends Controller
{
    /**
     * Show the numbers behind Kurozora.
     *
     * @param SiteStatsService $siteStatsService
     * @param PresenceTracker  $presenceTracker
     *
     * @return Application|Factory|View
     */
    public function index(SiteStatsService $siteStatsService, PresenceTracker $presenceTracker): Application|Factory|View
    {
        $isOwner = auth()->user()?->isSuperAdmin() ?? false;
        $monthLabels = collect(array_keys($siteStatsService->monthlyAdditions()['anime']))
            ->mapWithKeys(fn (string $month) => [$month => Carbon::createFromFormat('Y-m', $month)->isoFormat('MMM')])
            ->all();

        return view('stats.index', [
            'catalogTotals' => $siteStatsService->catalogTotals(),
            'monthlyAdditions' => $siteStatsService->monthlyAdditions(),
            'monthLabels' => $monthLabels,
            'matureShares' => $siteStatsService->matureShares(),
            'fillerSplit' => $siteStatsService->fillerSplit(),
            'community' => $siteStatsService->community(),
            'accounts' => $isOwner ? $siteStatsService->accounts() : null,
            'onlineCounts' => $isOwner ? $presenceTracker->counts() : null,
            'rootCertsStatus' => $isOwner ? Cache::get(RefreshAppleRootCerts::STATUS_CACHE_KEY) : null,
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
