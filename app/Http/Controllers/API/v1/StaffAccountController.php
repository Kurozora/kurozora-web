<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetStaffAccountsRequest;
use App\Http\Requests\UpdateStaffAccountRequest;
use App\Http\Resources\StaffAccountResource;
use App\Http\Resources\UserResourceBasic;
use App\Models\Achievement;
use App\Models\User;
use App\Services\StaffAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class StaffAccountController extends Controller
{
    /**
     * Returns the accounts matching a search, newest first.
     *
     * @param GetStaffAccountsRequest $request
     * @param StaffAccountService     $staffAccountService
     *
     * @return JsonResponse
     */
    public function index(GetStaffAccountsRequest $request, StaffAccountService $staffAccountService): JsonResponse
    {
        $data = $request->validated();
        $staffMember = auth()->user();
        $users = $staffAccountService->accounts((string) ($data['search'] ?? ''), (bool) ($data['unconfirmed'] ?? false), $staffMember->can('administer'), fn ($query) => $query->withProfileEagerLoad($staffMember))
            ->cursorPaginate($data['limit'] ?? 25)
            ->withQueryString();
        $nextPageURL = str_replace($request->root(), '', $users->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => collect($users->items())->map(fn (User $user) => UserResourceBasic::make($user)->includingStaffDetails()),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Returns an account with the staff tools' details.
     *
     * @param int $user
     *
     * @return JsonResponse
     */
    public function show(int $user): JsonResponse
    {
        $account = User::withProfileEagerLoad(auth()->user())->findOrFail($user);

        return JSONResult::success([
            'data' => [StaffAccountResource::make($account)],
        ]);
    }

    /**
     * Saves the account fields admins manage.
     *
     * @param UpdateStaffAccountRequest $request
     * @param int                       $user
     * @param StaffAccountService       $staffAccountService
     *
     * @return JsonResponse
     */
    public function update(UpdateStaffAccountRequest $request, int $user, StaffAccountService $staffAccountService): JsonResponse
    {
        $staffAccountService->saveAccount(User::findOrFail($user), $request->accountValues(), auth()->user());

        return $this->show($user);
    }

    /**
     * Emails the account a link to choose a new password.
     *
     * @param int                 $user
     * @param StaffAccountService $staffAccountService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function sendPasswordReset(int $user, StaffAccountService $staffAccountService): JsonResponse
    {
        $staffAccountService->sendPasswordReset(User::findOrFail($user), auth()->user());

        return JSONResult::success();
    }

    /**
     * Removes the account's profile picture or banner.
     *
     * @param int                 $user
     * @param string              $collection
     * @param StaffAccountService $staffAccountService
     *
     * @return JsonResponse
     */
    public function removeImage(int $user, string $collection, StaffAccountService $staffAccountService): JsonResponse
    {
        $staffAccountService->removeImage(User::findOrFail($user), $collection, auth()->user());

        return $this->show($user);
    }

    /**
     * Grants the account an achievement.
     *
     * @param int                 $user
     * @param int                 $achievement
     * @param StaffAccountService $staffAccountService
     *
     * @return JsonResponse
     */
    public function grantAchievement(int $user, int $achievement, StaffAccountService $staffAccountService): JsonResponse
    {
        $staffAccountService->grantAchievement(User::findOrFail($user), Achievement::findOrFail($achievement), auth()->user());

        return $this->show($user);
    }

    /**
     * Takes an achievement away from the account.
     *
     * @param int                 $user
     * @param int                 $achievement
     * @param StaffAccountService $staffAccountService
     *
     * @return JsonResponse
     */
    public function revokeAchievement(int $user, int $achievement, StaffAccountService $staffAccountService): JsonResponse
    {
        $staffAccountService->revokeAchievement(User::findOrFail($user), $achievement, auth()->user());

        return $this->show($user);
    }
}
