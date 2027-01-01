<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateGlyphPreferencesRequest;
use App\Support\GlyphPreferences;
use Illuminate\Http\JsonResponse;

class GlyphController extends Controller
{
    /**
     * Returns the user's favorite stickers and emoji, and the effects of their stickers.
     *
     * @return JsonResponse
     */
    public function preferences(): JsonResponse
    {
        return JSONResult::success([
            'data' => GlyphPreferences::of(auth()->user()),
        ]);
    }

    /**
     * Updates whether a sticker or emoji is a favorite, or the effect of a sticker.
     *
     * @param UpdateGlyphPreferencesRequest $request
     *
     * @return JsonResponse
     */
    public function updatePreferences(UpdateGlyphPreferencesRequest $request): JsonResponse
    {
        return JSONResult::success([
            'data' => GlyphPreferences::save(auth()->user(), $request->validated()),
        ]);
    }
}
