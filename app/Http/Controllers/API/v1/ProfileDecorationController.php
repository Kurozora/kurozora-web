<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProfileDecorationResource;
use App\Support\ProfileDecorations;
use Illuminate\Http\JsonResponse;

class ProfileDecorationController extends Controller
{
    /**
     * Returns the decorations people can put on their profile image and banner.
     *
     * @param ProfileDecorations $profileDecorations
     *
     * @return JsonResponse
     */
    public function index(ProfileDecorations $profileDecorations): JsonResponse
    {
        return JSONResult::success([
            'data' => ProfileDecorationResource::collection($profileDecorations->all()->values()),
        ]);
    }
}
