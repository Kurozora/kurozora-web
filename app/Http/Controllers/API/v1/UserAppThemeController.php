<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserAppThemeRequest;
use App\Http\Resources\UserAppThemeResource;
use App\Models\UserAppTheme;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class UserAppThemeController extends Controller
{
    /**
     * Returns the signed-in user's personal custom themes.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        return JSONResult::success([
            'data' => UserAppThemeResource::collection(auth()->user()->customAppThemes)
        ]);
    }

    /**
     * Saves a new personal custom theme for the signed-in user.
     *
     * @param UpdateUserAppThemeRequest $request
     * @return JsonResponse
     */
    public function store(UpdateUserAppThemeRequest $request): JsonResponse
    {
        $userAppTheme = auth()->user()->customAppThemes()->create($request->validated());

        return JSONResult::success([
            'data' => UserAppThemeResource::collection([$userAppTheme])
        ]);
    }

    /**
     * Updates one of the signed-in user's personal custom themes.
     *
     * @param UpdateUserAppThemeRequest $request
     * @param UserAppTheme $userAppTheme
     * @return JsonResponse
     * @throws ModelNotFoundException
     */
    public function update(UpdateUserAppThemeRequest $request, UserAppTheme $userAppTheme): JsonResponse
    {
        $this->ensureOwnedByCurrentUser($userAppTheme);

        $userAppTheme->update($request->validated());

        return JSONResult::success([
            'data' => UserAppThemeResource::collection([$userAppTheme])
        ]);
    }

    /**
     * Deletes one of the signed-in user's personal custom themes.
     *
     * @param UserAppTheme $userAppTheme
     * @return Response
     * @throws ModelNotFoundException
     */
    public function destroy(UserAppTheme $userAppTheme): Response
    {
        $this->ensureOwnedByCurrentUser($userAppTheme);

        $userAppTheme->delete();

        return response()->noContent();
    }

    /**
     * Guards a custom theme that belongs to someone else from being viewed or changed.
     *
     * @param UserAppTheme $userAppTheme
     * @return void
     * @throws ModelNotFoundException
     */
    private function ensureOwnedByCurrentUser(UserAppTheme $userAppTheme): void
    {
        if ((int) $userAppTheme->user_id !== auth()->id()) {
            throw (new ModelNotFoundException)->setModel(UserAppTheme::class, [$userAppTheme->id]);
        }
    }
}
