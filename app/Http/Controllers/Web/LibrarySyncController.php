<?php

namespace App\Http\Controllers\Web;

use App\Enums\LibraryChange;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeLibraryRequest;
use App\Http\Requests\GetLibraryChangesRequest;
use App\Services\LibraryCopyService;
use App\Services\LibraryService;
use Illuminate\Http\JsonResponse;

class LibrarySyncController extends Controller
{
    /**
     * Returns what changed in the libraries of the authenticated user.
     *
     * @param GetLibraryChangesRequest $request
     *
     * @return JsonResponse
     */
    public function show(GetLibraryChangesRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($request->validated('account') === $user->uuid, 409);

        $syncedAt = now()->subSecond()->timestamp;
        $stateVersion = (int) $user->state_version;
        $includesSchedules = $request->boolean('schedules');
        $hasChanges = $includesSchedules || $stateVersion !== (int) $request->validated('version');
        $libraries = [];

        foreach (UserLibraryKind::getValues() as $kind) {
            $copy = new LibraryCopyService($user, $user, $kind);
            $since = $request->since($kind);

            if ($since === null) {
                $libraries[$kind] = ['total' => $copy->total()];
            } elseif ($hasChanges) {
                $libraries[$kind] = $copy->changes($since, $includesSchedules);
            }
        }

        return response()->json(
            [
                'syncedAt' => $syncedAt,
                'stateVersion' => $stateVersion,
                'libraries' => (object) $libraries,
            ],
            headers: ['Cache-Control' => 'no-store, private'],
            options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );
    }

    /**
     * Applies a change to titles of the authenticated user.
     *
     * @param ChangeLibraryRequest $request
     * @param LibraryService       $libraryService
     *
     * @return JsonResponse
     */
    public function update(ChangeLibraryRequest $request, LibraryService $libraryService): JsonResponse
    {
        $user = $request->user();
        abort_unless($request->validated('account') === $user->uuid, 409);

        $kind = (int) $request->validated('kind');
        $modelClass = UserLibraryKind::modelClass($kind);
        $change = (int) $request->validated('change');
        $slugs = array_unique($request->validated('slugs'));
        $value = $request->validated('value');
        $editedAt = $request->editedAt();
        $titles = $libraryService->titles($user, $kind, $slugs);
        $restriction = null;

        switch ($change) {
            case LibraryChange::Status:
                $newTitles = $modelClass::whereIn('slug', array_diff($slugs, $titles->pluck('slug')->all()))->get();
                $libraryService->move($user, $titles->concat($newTitles), UserLibraryStatus::fromValue((int) $value), $editedAt);
                break;
            case LibraryChange::Removal:
                $libraryService->remove($user, $titles, $editedAt);
                break;
            case LibraryChange::Favorite:
                $libraryService->setFavorited($user, $titles, (bool) $value, $editedAt);
                break;
            case LibraryChange::Reminder:
                $libraryService->setReminded($user, $titles, (bool) $value, $editedAt);
                break;
            case LibraryChange::Visibility:
                $libraryService->update($user, $titles, ['is_hidden' => (bool) $value], $editedAt);
                break;
            case LibraryChange::Rating:
                foreach ($titles as $title) {
                    $restriction = $title->ratingRestrictionFor($user);

                    if ($restriction !== null) {
                        break;
                    }

                    $libraryService->rate($user, $title, ['rating' => (float) $value], $editedAt);
                }
                break;
        }

        return response()->json([
            'alert' => $restriction === null ? null : [
                'title' => __('Rating Failed'),
                'message' => $restriction,
            ],
        ]);
    }
}
