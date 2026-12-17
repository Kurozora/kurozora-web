<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\RefreshEntryRequest;
use App\Models\Studio;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class StudioEditingController extends LookupEditingController
{
    /**
     * The model of the kind the controller edits.
     *
     * @var string
     */
    const string MODEL = Studio::class;

    /**
     * Returns the sources the studio can be refreshed from.
     *
     * @param string $entryKey
     *
     * @return JsonResponse
     */
    public function refreshSources(string $entryKey): JsonResponse
    {
        return $this->entryRefreshSources($this->routeEntry($entryKey));
    }

    /**
     * Refreshes the studio from the picked sources.
     *
     * @param RefreshEntryRequest $request
     * @param string              $entryKey
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function refresh(RefreshEntryRequest $request, string $entryKey): JsonResponse
    {
        return $this->refreshEntry($request, $this->routeEntry($entryKey));
    }
}
