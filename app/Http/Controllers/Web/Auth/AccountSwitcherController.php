<?php

namespace App\Http\Controllers\Web\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountSwitcherService;
use App\Services\ImpersonationService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountSwitcherController extends Controller
{
    /**
     * Show the accounts signed in on this browser.
     *
     * @param AccountSwitcherService $accountSwitcherService
     *
     * @return Application|Factory|View
     */
    public function settings(AccountSwitcherService $accountSwitcherService): Application|Factory|View
    {
        return view('profile.settings.switch-account', [
            'user' => auth()->user(),
            'accounts' => $accountSwitcherService->accounts(),
            'signedInAccounts' => $accountSwitcherService->signedInAccounts(),
        ]);
    }

    /**
     * Start adding another account.
     *
     * @param Request                $request
     * @param AccountSwitcherService $accountSwitcherService
     * @param ImpersonationService   $impersonationService
     *
     * @return RedirectResponse
     */
    public function create(Request $request, AccountSwitcherService $accountSwitcherService, ImpersonationService $impersonationService): RedirectResponse
    {
        abort_if($impersonationService->isImpersonating(), 403);

        $accountSwitcherService->startAddingAccount($this->returnURL($request));

        return to_route('sign-in');
    }

    /**
     * Switch to another account.
     *
     * @param Request                $request
     * @param User                   $user
     * @param AccountSwitcherService $accountSwitcherService
     * @param ImpersonationService   $impersonationService
     *
     * @return RedirectResponse
     */
    public function update(Request $request, User $user, AccountSwitcherService $accountSwitcherService, ImpersonationService $impersonationService): RedirectResponse
    {
        abort_if($impersonationService->isImpersonating(), 403);

        $returnURL = $this->returnURL($request);

        if ($user->is(auth()->user())) {
            return redirect()->to($returnURL);
        }

        $account = $accountSwitcherService->signedInAccounts()->find($user->id);

        if ($account === null) {
            $accountSwitcherService->startAddingAccount($returnURL);

            return to_route('sign-in')
                ->with('status', __('Sign in again to use :x.', ['x' => $user->username]));
        }

        $accountSwitcherService->switchTo($account);

        return redirect()->to($returnURL);
    }

    /**
     * Sign out of another account.
     *
     * @param User                   $user
     * @param AccountSwitcherService $accountSwitcherService
     *
     * @return RedirectResponse
     */
    public function destroy(User $user, AccountSwitcherService $accountSwitcherService): RedirectResponse
    {
        $accountSwitcherService->forget($user);

        return to_route('profile.settings.switch-account');
    }

    /**
     * Returns the address of the page the request was made from.
     *
     * @param Request $request
     *
     * @return string
     */
    private function returnURL(Request $request): string
    {
        $path = $request->string('return_to')->toString();

        return preg_match('#\A/(?![/\\\\])[^\\\\\p{Cc}]*\z#u', $path) === 1 ? url($path) : route('home');
    }
}
