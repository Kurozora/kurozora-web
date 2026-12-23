<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetUserListRandomRequest;
use App\Http\Resources\AnimeResourceIdentity;
use App\Http\Resources\GameResourceIdentity;
use App\Http\Resources\LiteratureResourceIdentity;
use App\Models\Anime;
use App\Models\Game;
use App\Models\Manga;
use App\Models\User;
use App\Services\UserListRandomService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

class UserListRandomController extends Controller
{
    /**
     * Returns a random title from a person's library, from one status when given.
     *
     * @param GetUserListRandomRequest $request
     * @param UserListRandomService    $userListRandomService
     * @param User                     $user
     *
     * @return JsonResponse
     */
    public function library(GetUserListRandomRequest $request, UserListRandomService $userListRandomService, User $user): JsonResponse
    {
        $status = $request->validated()['status'] ?? null;
        $status = match (true) {
            $status === null => null,
            is_numeric($status) => UserLibraryStatus::fromValue((int) $status)->value,
            default => UserLibraryStatus::fromKey((string) $status)->value,
        };
        $kind = $request->kind();

        return $this->picked($kind, $userListRandomService->library($user, $this->modelClass($kind), $status));
    }

    /**
     * Returns a random title from a person's favorites.
     *
     * @param GetUserListRandomRequest $request
     * @param UserListRandomService    $userListRandomService
     * @param User                     $user
     *
     * @return JsonResponse
     */
    public function favorite(GetUserListRandomRequest $request, UserListRandomService $userListRandomService, User $user): JsonResponse
    {
        $kind = $request->kind();

        return $this->picked($kind, $userListRandomService->favorite($user, $this->modelClass($kind)));
    }

    /**
     * Returns a random title from the signed in person's reminders.
     *
     * @param GetUserListRandomRequest $request
     * @param UserListRandomService    $userListRandomService
     *
     * @return JsonResponse
     */
    public function reminder(GetUserListRandomRequest $request, UserListRandomService $userListRandomService): JsonResponse
    {
        $kind = $request->kind();

        return $this->picked($kind, $userListRandomService->reminder(auth()->user(), $this->modelClass($kind)));
    }

    /**
     * The model class of a kind of title.
     *
     * @param int $kind
     *
     * @return string
     */
    private function modelClass(int $kind): string
    {
        return match ($kind) {
            UserLibraryKind::Manga => Manga::class,
            UserLibraryKind::Game => Game::class,
            default => Anime::class,
        };
    }

    /**
     * The response with a picked title, or no titles when none matches.
     *
     * @param int        $kind
     * @param Model|null $title
     *
     * @return JsonResponse
     */
    private function picked(int $kind, ?Model $title): JsonResponse
    {
        $titles = $title === null ? [] : [$title];

        return JSONResult::success([
            'data' => match ($kind) {
                UserLibraryKind::Manga => LiteratureResourceIdentity::collection($titles),
                UserLibraryKind::Game => GameResourceIdentity::collection($titles),
                default => AnimeResourceIdentity::collection($titles),
            },
        ]);
    }
}
