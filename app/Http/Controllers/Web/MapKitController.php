<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AppleMapsService;
use Illuminate\Http\JsonResponse;

class MapKitController extends Controller
{
    /**
     * Returns a MapKit JS token and its expiry timestamp.
     *
     * @param AppleMapsService $appleMaps
     *
     * @return JsonResponse
     */
    public function token(AppleMapsService $appleMaps): JsonResponse
    {
        return response()->json($appleMaps->token());
    }
}
