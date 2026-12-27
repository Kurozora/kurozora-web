<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\MuteWordRequest;
use App\Http\Resources\FeedMessageResource;
use App\Http\Resources\UserResourceIdentity;
use App\Models\User;
use App\Models\UserMutedWord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UserMuteController extends Controller
{
    /**
     * Get the list of muted users.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    public function users(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();
        $mutedUsers = $request->user()
            ->mutedUsers()
            ->orderBy('username')
            ->cursorPaginate($data['limit'] ?? 25);

        $nextPageURL = str_replace($request->root(), '', $mutedUsers->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => UserResourceIdentity::collection($mutedUsers),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Mute the specified user.
     *
     * @param Request $request
     * @param User    $user
     *
     * @return JsonResponse
     */
    public function muteUser(Request $request, User $user): JsonResponse
    {
        $authUser = $request->user();

        if ($authUser->id === $user->id) {
            throw new BadRequestHttpException('You cannot mute yourself.');
        }

        return JSONResult::success([
            'data' => [
                'isMuted' => $authUser->toggleMute($user),
            ]
        ]);
    }

    /**
     * Get the list of muted conversations.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    public function conversations(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $feedMessages = $user->mutedFeedMessages()
            ->forResource($user)
            ->orderByPivot('id', 'desc')
            ->cursorPaginate($data['limit'] ?? 25);

        $nextPageURL = str_replace($request->root(), '', $feedMessages->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => FeedMessageResource::collection($feedMessages),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Get the list of muted words.
     *
     * @param Request $request
     *
     * @return JsonResponse
     */
    public function words(Request $request): JsonResponse
    {
        return $this->mutedWords($request->user());
    }

    /**
     * Mute the given word.
     *
     * @param MuteWordRequest $request
     *
     * @return JsonResponse
     */
    public function muteWord(MuteWordRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        if ($user->muteWord($data['word']) === null) {
            throw new ConflictHttpException(__('You can mute up to :x words.', ['x' => UserMutedWord::MAX_COUNT]));
        }

        return $this->mutedWords($user);
    }

    /**
     * Unmute the given word.
     *
     * @param MuteWordRequest $request
     *
     * @return JsonResponse
     */
    public function unmuteWord(MuteWordRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $user->mutedWords()
            ->where('word', '=', UserMutedWord::normalize($data['word']))
            ->delete();

        return $this->mutedWords($user);
    }

    /**
     * Returns the response of the user's muted words, newest first.
     *
     * @param User $user
     *
     * @return JsonResponse
     */
    private function mutedWords(User $user): JsonResponse
    {
        return JSONResult::success([
            'data' => $user->mutedWords()
                ->latest('id')
                ->pluck('word'),
        ]);
    }
}
