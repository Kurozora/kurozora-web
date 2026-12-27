<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSidebarPinsRequest;
use App\Services\SidebarPinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SidebarController extends Controller
{
    /**
     * Returns the pinned pages and library counts of the authenticated user.
     *
     * @param Request           $request
     * @param SidebarPinService $sidebarPinService
     *
     * @return JsonResponse
     */
    public function show(Request $request, SidebarPinService $sidebarPinService): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'pins' => $sidebarPinService->pins($user),
            'counts' => $request->boolean('counts') ? $sidebarPinService->libraryCounts($user) : null,
        ]);
    }

    /**
     * Replaces the pinned pages of the authenticated user.
     *
     * @param UpdateSidebarPinsRequest $request
     * @param SidebarPinService        $sidebarPinService
     *
     * @return JsonResponse
     */
    public function updatePins(UpdateSidebarPinsRequest $request, SidebarPinService $sidebarPinService): JsonResponse
    {
        $user = $request->user();
        $sidebarPinService->replace($user, $request->validated('pins'));

        return response()->json([
            'pins' => $sidebarPinService->pins($user),
        ]);
    }
}
