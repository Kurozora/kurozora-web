<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\DiscordService;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class DiscordController extends Controller
{
    /**
     * Redirect the signed-in user to Discord to connect their account.
     *
     * @return RedirectResponse
     */
    public function connect(): RedirectResponse
    {
        return Socialite::driver('discord')->redirect();
    }

    /**
     * Handle Discord's callback and store the connection.
     *
     * @param Request        $request
     * @param DiscordService $discordService
     *
     * @return RedirectResponse
     */
    public function callback(Request $request, DiscordService $discordService): RedirectResponse
    {
        if ($discordService->isAppAuthorization((string) $request->string('state'))) {
            return redirect()->away('kurozora://discord?' . http_build_query($request->only(['code', 'state', 'error'])));
        }

        if (auth()->guest()) {
            return to_route('sign-in');
        }

        if (!$request->filled('code')) {
            return to_route('profile.settings.account.discord');
        }

        try {
            $discordService->connect(auth()->user(), Socialite::driver('discord')->user());
        } catch (InvalidStateException|ClientException) {
            return to_route('profile.settings.account.discord')->with('error', __('Discord couldn’t be connected. Please try again.'));
        } catch (ValidationException $exception) {
            return to_route('profile.settings.account.discord')->with('error', $exception->getMessage());
        }

        return to_route('profile.settings.account.discord')->with('success', __('Discord connected.'));
    }
}
