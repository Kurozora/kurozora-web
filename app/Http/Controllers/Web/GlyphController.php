<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateGlyphPreferencesRequest;
use App\Support\GlyphCatalog;
use App\Support\GlyphPreferences;
use Illuminate\Http\JsonResponse;

class GlyphController extends Controller
{
    /**
     * Returns every sticker, for the info of a sticker in a post.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        return response()->json(GlyphCatalog::stickers());
    }

    /**
     * Returns the user's favorite stickers and emoji, and the effects of their stickers.
     *
     * @return JsonResponse
     */
    public function preferences(): JsonResponse
    {
        return response()->json(GlyphPreferences::of(auth()->user()));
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
        return response()->json(GlyphPreferences::save(auth()->user(), $request->validated()));
    }
}
