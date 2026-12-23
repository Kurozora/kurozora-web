<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\MediaCollection;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetAppStoreEventFormRequest;
use App\Http\Requests\GetStaffContentRequest;
use App\Http\Requests\RequestAppStoreEventRequest;
use App\Http\Resources\AppStoreEventResource;
use App\Http\Resources\StaffTitleResource;
use App\Jobs\CreateAppStoreAnimeEvent;
use App\Models\Anime;
use App\Models\AppStoreEvent;
use App\Services\AppStoreAnimeEventService;
use App\Services\StaffContentService;
use App\Support\EntryPresentation;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class StaffAppStoreEventController extends Controller
{
    /**
     * Returns the form of a new App Store event.
     *
     * @param GetAppStoreEventFormRequest $request
     * @param StaffContentService         $staffContentService
     *
     * @return JsonResponse
     */
    public function create(GetAppStoreEventFormRequest $request, StaffContentService $staffContentService): JsonResponse
    {
        $animeID = $request->validated('anime');
        $anime = $animeID === null ? null : Anime::withoutGlobalScopes()
            ->with(['translation', ...EntryPresentation::withImages(MediaCollection::Poster)])
            ->findOrFail((int) $animeID);
        $options = fn (array $names) => collect($names)->map(fn (string $name, string $value) => ['value' => $value, 'name' => $name])->values()->all();

        return JSONResult::success([
            'data' => [[
                'id' => null,
                'type' => 'app-store-event-forms',
                'attributes' => [
                    'values' => [...$staffContentService->appStoreEventDefaults(), ...($anime === null ? [] : $staffContentService->appStoreEventValuesOf($anime))],
                    'anime' => $anime === null ? null : StaffTitleResource::make($anime, EntryPresentation::titleDetail($anime)),
                    'badges' => $options(StaffContentService::appStoreEventBadgeNames()),
                    'priorities' => $options(['NORMAL' => __('Normal'), 'HIGH' => __('High')]),
                    'locales' => $options(StaffContentService::appStoreEventLocaleNames()),
                    'primaryLocale' => AppStoreAnimeEventService::PRIMARY_LOCALE,
                    'nameLimit' => AppStoreAnimeEventService::COPY_LIMITS['name'],
                    'shortDescriptionLimit' => AppStoreAnimeEventService::COPY_LIMITS['short'],
                    'longDescriptionLimit' => AppStoreAnimeEventService::COPY_LIMITS['long'],
                    'maximumEventDays' => CreateAppStoreAnimeEvent::MAX_EVENT_DAYS,
                    'maximumPublishLeadDays' => CreateAppStoreAnimeEvent::MAX_PUBLISH_LEAD_DAYS,
                ],
            ]],
        ]);
    }

    /**
     * Returns the anime matching a search.
     *
     * @param GetStaffContentRequest $request
     * @param StaffContentService    $staffContentService
     *
     * @return JsonResponse
     */
    public function anime(GetStaffContentRequest $request, StaffContentService $staffContentService): JsonResponse
    {
        return JSONResult::success([
            'data' => array_map(fn (array $row) => [
                'id' => (string) $row['id'],
                'type' => 'staff-subjects',
                'attributes' => $row,
            ], $staffContentService->appStoreEventAnimeMatches((string) ($request->validated('search') ?? ''))),
        ]);
    }

    /**
     * Asks App Store Connect for an event.
     *
     * @param RequestAppStoreEventRequest $request
     * @param StaffContentService         $staffContentService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function store(RequestAppStoreEventRequest $request, StaffContentService $staffContentService): JsonResponse
    {
        $staffContentService->requestAppStoreEvent($request->eventValues(), auth()->user());

        return JSONResult::success();
    }

    /**
     * Returns an App Store event.
     *
     * @param int $id
     *
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $event = AppStoreEvent::withoutGlobalScopes()
            ->with([
                'model' => fn (MorphTo $morphTo) => $morphTo->withoutGlobalScopes()->morphWith([Anime::class => ['translation', ...EntryPresentation::withImages(MediaCollection::Poster)]]),
                'creator',
            ])
            ->findOrFail($id);

        return JSONResult::success([
            'data' => [AppStoreEventResource::make($event)],
        ]);
    }
}
