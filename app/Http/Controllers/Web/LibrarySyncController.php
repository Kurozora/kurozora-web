<?php

namespace App\Http\Controllers\Web;

use App\Enums\LibraryChange;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeLibraryRequest;
use App\Http\Requests\GetLibraryChangesRequest;
use App\Services\LibraryBatchService;
use App\Services\LibraryCopyService;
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
        abort_unless($request->validated('account') === $user->slug, 409);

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
     * @param LibraryBatchService  $libraryBatchService
     *
     * @return JsonResponse
     */
    public function update(ChangeLibraryRequest $request, LibraryBatchService $libraryBatchService): JsonResponse
    {
        $user = $request->user();
        abort_unless($request->validated('account') === $user->slug, 409);

        $kind = (int) $request->validated('kind');
        $slugs = array_unique($request->validated('slugs'));
        $value = $request->validated('value');
        $titles = $libraryBatchService->titles($user, $kind, $slugs);
        $restriction = null;

        switch ((int) $request->validated('change')) {
            case LibraryChange::Status:
                $status = UserLibraryStatus::fromValue((int) $value);
                $newSlugs = array_diff($slugs, $titles->pluck('slug')->all());

                $libraryBatchService->move($user, $titles, $status);
                $libraryBatchService->add($user, UserLibraryKind::modelClass($kind)::whereIn('slug', $newSlugs)->get(), $status);
                break;
            case LibraryChange::Removal:
                $libraryBatchService->remove($user, $titles);
                break;
            case LibraryChange::Favorite:
                $libraryBatchService->setFavorited($user, $titles, (bool) $value);
                break;
            case LibraryChange::Reminder:
                $libraryBatchService->setReminded($user, $titles, (bool) $value);
                break;
            case LibraryChange::Visibility:
                $libraryBatchService->setHidden($user, $titles, (bool) $value);
                break;
            case LibraryChange::Rating:
                $restriction = $libraryBatchService->rate($user, $titles, (float) $value);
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
