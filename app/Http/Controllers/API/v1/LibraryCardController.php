<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetLibraryCardRequest;
use App\Http\Requests\GetLibraryCardTitlesRequest;
use App\Http\Resources\LibraryCardResource;
use App\Http\Resources\LibraryCardTitleResource;
use App\Models\User;
use App\Support\LibraryCard;
use App\Support\LibraryCardTitles;
use Illuminate\Http\JsonResponse;

class LibraryCardController extends Controller
{
    /**
     * Returns the share card of a user's library.
     *
     * @param GetLibraryCardRequest $request
     * @param User                  $user
     *
     * @return JsonResponse
     */
    public function show(GetLibraryCardRequest $request, User $user): JsonResponse
    {
        return JSONResult::success([
            'data' => [
                LibraryCardResource::make(LibraryCard::make($user, $request->kind(), $request->choice())),
            ],
        ]);
    }

    /**
     * Returns the titles the authenticated user can put on their card.
     *
     * @param GetLibraryCardTitlesRequest $request
     *
     * @return JsonResponse
     */
    public function titles(GetLibraryCardTitlesRequest $request): JsonResponse
    {
        $status = $request->validated('status');
        $titles = LibraryCardTitles::paginate(
            $request->user(),
            (int) $request->validated('kind'),
            $status === null ? null : (int) $status,
            (string) $request->validated('query')
        );
        $nextPageURL = str_replace($request->root(), '', $titles->withQueryString()->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => LibraryCardTitleResource::collection($titles),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
            'total' => $titles->total(),
        ]);
    }

    /**
     * Remembers what the authenticated user picked for their card.
     *
     * @param GetLibraryCardRequest $request
     *
     * @return JsonResponse
     */
    public function update(GetLibraryCardRequest $request): JsonResponse
    {
        $user = $request->user();
        LibraryCard::remember($user, $request->kind(), $request->choice());

        return JSONResult::success([
            'data' => [
                LibraryCardResource::make(LibraryCard::make($user, $request->kind())),
            ],
        ]);
    }
}
