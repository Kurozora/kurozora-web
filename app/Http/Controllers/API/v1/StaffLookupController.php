<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetStaffLookupsRequest;
use App\Services\StaffLookupService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

class StaffLookupController extends Controller
{
    /**
     * Returns the lookups of a kind matching a search.
     *
     * @param GetStaffLookupsRequest $request
     * @param string                 $kind
     * @param StaffLookupService     $staffLookupService
     *
     * @return JsonResponse
     */
    public function lookups(GetStaffLookupsRequest $request, string $kind, StaffLookupService $staffLookupService): JsonResponse
    {
        abort_unless($staffLookupService->canBrowse($kind, auth()->user()), 403);

        $data = $request->validated();
        $lookups = $staffLookupService->lookups($kind, (string) ($data['search'] ?? ''))
            ->simplePaginate($data['limit'] ?? 25)
            ->withQueryString();
        $nextPageURL = str_replace($request->root(), '', $lookups->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => collect($lookups->items())->map(function (Model $lookup) use ($kind, $staffLookupService) {
                $row = $staffLookupService->row($kind, $lookup);

                return [
                    'id' => (string) $lookup->getKey(),
                    'type' => 'staff-lookups',
                    'attributes' => [
                        'kind' => $kind,
                        'name' => $row['label'],
                        'detail' => $row['detail'] === '' ? null : $row['detail'],
                        'imageURL' => $staffLookupService->pictureURL($kind, $lookup),
                        'isNSFW' => $row['isNSFW'],
                    ],
                ];
            })->values(),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }
}
