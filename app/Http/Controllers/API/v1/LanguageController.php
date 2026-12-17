<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\Language;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Resources\LanguageResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;

class LanguageController extends Controller
{
    /**
     * Generate an overview of languages.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        return JSONResult::success([
            'data' => LanguageResource::collection(array_values(Language::getInstances()))
        ]);
    }

    /**
     * Shows language details
     *
     * @param string $language
     * @return JsonResponse
     */
    public function details(string $language): JsonResponse
    {
        $language = Language::coerce((int) $language) ?? throw new ModelNotFoundException;

        return JSONResult::success([
            'data' => LanguageResource::collection([$language])
        ]);
    }
}
