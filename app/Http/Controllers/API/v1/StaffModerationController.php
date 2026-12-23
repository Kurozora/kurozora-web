<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetModeratedItemsRequest;
use App\Http\Requests\UpdateModeratedFlagRequest;
use App\Http\Requests\UpdateModeratedTextRequest;
use App\Http\Resources\ModeratedItemResource;
use App\Services\ModerationService;
use App\Support\ModeratedItemCards;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class StaffModerationController extends Controller
{
    /**
     * Returns the items of a kind matching a search, newest first.
     *
     * @param GetModeratedItemsRequest $request
     * @param string                   $kind
     * @param ModerationService        $moderationService
     *
     * @return JsonResponse
     */
    public function index(GetModeratedItemsRequest $request, string $kind, ModerationService $moderationService): JsonResponse
    {
        $data = $request->validated();
        $page = $moderationService->items($kind, $data['search'] ?? '')
            ->cursorPaginate($data['limit'] ?? 25)
            ->withQueryString();
        $items = EloquentCollection::make($page->items())->load(['user' => fn ($query) => $query->withProfileEagerLoad(auth()->user())]);
        $cards = ModeratedItemCards::make($items);
        $nextPageURL = str_replace($request->root(), '', $page->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => $items
                ->map(fn (Model $item) => new ModeratedItemResource($item, $cards[$item::class . ':' . $item->getKey()]))
                ->values(),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Replaces the text of an item.
     *
     * @param UpdateModeratedTextRequest $request
     * @param string                     $kind
     * @param int                        $item
     * @param ModerationService          $moderationService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function text(UpdateModeratedTextRequest $request, string $kind, int $item, ModerationService $moderationService): JsonResponse
    {
        $model = $moderationService->item($kind, $item);
        $moderationService->replaceText($model, (string) ($request->validated('text') ?? ''), auth()->user());

        return $this->itemResponse($kind, $item, $moderationService);
    }

    /**
     * Turns a flag of an item on or off.
     *
     * @param UpdateModeratedFlagRequest $request
     * @param string                     $kind
     * @param int                        $item
     * @param ModerationService          $moderationService
     *
     * @return JsonResponse
     */
    public function flags(UpdateModeratedFlagRequest $request, string $kind, int $item, ModerationService $moderationService): JsonResponse
    {
        $data = $request->validated();
        $moderationService->setFlag($moderationService->item($kind, $item), $data['flag'], (bool) $data['isOn'], auth()->user());

        return $this->itemResponse($kind, $item, $moderationService);
    }

    /**
     * Deletes an item.
     *
     * @param string            $kind
     * @param int               $item
     * @param ModerationService $moderationService
     *
     * @return JsonResponse
     */
    public function destroy(string $kind, int $item, ModerationService $moderationService): JsonResponse
    {
        $moderationService->delete($moderationService->item($kind, $item));

        return JSONResult::success();
    }

    /**
     * Returns an item as it is now.
     *
     * @param string            $kind
     * @param int               $itemID
     * @param ModerationService $moderationService
     *
     * @return JsonResponse
     */
    private function itemResponse(string $kind, int $itemID, ModerationService $moderationService): JsonResponse
    {
        $item = $moderationService->item($kind, $itemID)->load(['user' => fn ($query) => $query->withProfileEagerLoad(auth()->user())]);
        $item->setAttribute('open_reports_count', $moderationService->openReportsOf($item->getMorphClass(), $itemID)->count());
        $cards = ModeratedItemCards::make(collect([$item]));

        return JSONResult::success([
            'data' => [new ModeratedItemResource($item, $cards[$item::class . ':' . $itemID])],
        ]);
    }
}
