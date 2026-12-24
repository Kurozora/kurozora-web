<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\PatreonService;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class PatreonController extends Controller
{
    /**
     * Redirect the signed-in user to Patreon to connect their account.
     *
     * @return RedirectResponse
     */
    public function connect(): RedirectResponse
    {
        return Socialite::driver('patreon')->redirect();
    }

    /**
     * Handle Patreon's callback and store the connection.
     *
     * @param Request        $request
     * @param PatreonService $patreonService
     *
     * @return RedirectResponse
     */
    public function callback(Request $request, PatreonService $patreonService): RedirectResponse
    {
        if ($patreonService->isAppAuthorization((string) $request->string('state'))) {
            return redirect()->away('kurozora://patreon?' . http_build_query($request->only(['code', 'state', 'error'])));
        }

        if (auth()->guest()) {
            return to_route('sign-in');
        }

        if (!$request->filled('code')) {
            return to_route('profile.settings.account.patreon');
        }

        try {
            $patreonService->connect(auth()->user(), Socialite::driver('patreon')->user());
        } catch (InvalidStateException|ClientException) {
            return to_route('profile.settings.account.patreon')->with('error', __('Patreon couldn’t be connected. Please try again.'));
        } catch (ValidationException $exception) {
            return to_route('profile.settings.account.patreon')->with('error', $exception->getMessage());
        }

        return to_route('profile.settings.account.patreon')->with('success', __('Patreon connected.'));
    }
}
