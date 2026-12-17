<?php

namespace App\Http\Controllers\Web\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ImpersonationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;

class ImpersonateController extends Controller
{
    /**
     * Sign the owner in as the user.
     *
     * @param User                 $user
     * @param ImpersonationService $impersonationService
     *
     * @return RedirectResponse
     * @throws AuthorizationException
     */
    public function startImpersonating(User $user, ImpersonationService $impersonationService): RedirectResponse
    {
        $impersonationService->start(auth()->user(), $user);

        return to_route('home');
    }

    /**
     * Stop impersonating a user.
     *
     * @param ImpersonationService $impersonationService
     *
     * @return RedirectResponse
     */
    public function stopImpersonating(ImpersonationService $impersonationService): RedirectResponse
    {
        $impersonatedUser = auth()->user();

        if (!$impersonationService->isImpersonating()) {
            return to_route('home');
        }

        $impersonationService->stop();

        return $impersonatedUser === null ? to_route('home') : to_route('staff.users.show', $impersonatedUser);
    }
}
