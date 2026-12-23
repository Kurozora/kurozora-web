<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\UserRole;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeStaffRolesRequest;
use App\Http\Requests\ReinstateStaffRolesRequest;
use App\Http\Resources\StaffRoleResource;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class StaffRoleController extends Controller
{
    /**
     * Returns the accounts with roles or suspended roles.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $staff = User::where(fn ($query) => $query->where('role_flags', '<>', UserRole::None)->orWhereNotNull('roles_suspended_at'))
            ->withProfileEagerLoad(auth()->user())
            ->orderBy('username')
            ->get();

        return JSONResult::success([
            'data' => StaffRoleResource::collection($staff),
        ]);
    }

    /**
     * Returns an account's roles.
     *
     * @param int $user
     *
     * @return JsonResponse
     */
    public function show(int $user): JsonResponse
    {
        return JSONResult::success([
            'data' => [StaffRoleResource::make(User::withProfileEagerLoad(auth()->user())->findOrFail($user))],
        ]);
    }

    /**
     * Sets the roles of a user.
     *
     * @param ChangeStaffRolesRequest $request
     * @param User                    $user
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function update(ChangeStaffRolesRequest $request, User $user): JsonResponse
    {
        $this->ensureIsNotOwner($user);

        $user->changeRoles(array_reduce($request->validated('roles'), fn (int $roleFlags, int $role) => $roleFlags | $role, 0), auth()->user());

        return JSONResult::success();
    }

    /**
     * Reinstates the suspended roles of a user.
     *
     * @param ReinstateStaffRolesRequest $request
     * @param User                       $user
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function reinstate(ReinstateStaffRolesRequest $request, User $user): JsonResponse
    {
        $this->ensureIsNotOwner($user);

        if ($user->roles_suspended_at !== null) {
            $user->reinstateRoles(auth()->user());
        }

        return JSONResult::success();
    }

    /**
     * Ensures the user isn't the owner.
     *
     * @param User $user
     *
     * @return void
     * @throws AuthorizationException
     */
    private function ensureIsNotOwner(User $user): void
    {
        if ($user->isSuperAdmin()) {
            throw new AuthorizationException(__('The owner’s roles can’t be changed.'));
        }
    }
}
