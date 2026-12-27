<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Traits\Controller\ShowsSignedOutPage;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;

class MeController extends Controller
{
    use ShowsSignedOutPage;

    /**
     * Returns the profile details for the authenticated user.
     *
     * @param Request $request
     * @return Application|Redirector|RedirectResponse
     */
    public function index(Request $request): Application|Redirector|RedirectResponse
    {
        return redirect(route('profile.details', ['user' => auth()->user()]));
    }

    /**
     * Send the signed-in user to their favorites.
     *
     * @param Request $request
     *
     * @return Application|Factory|RedirectResponse|View
     */
    public function favorites(Request $request): Application|Factory|RedirectResponse|View
    {
        if (!$request->user()) {
            return $this->signedOutPage(
                title: __('Favorites'),
                icon: 'heart_fill',
                heading: __('No Favorites'),
                description: __('Favorites are only available to registered Kurozora users.'),
            );
        }

        return to_route('profile.anime.favorites', $request->user());
    }

    /**
     * Send the signed-in user to their reminders.
     *
     * @param Request $request
     *
     * @return Application|Factory|RedirectResponse|View
     */
    public function reminders(Request $request): Application|Factory|RedirectResponse|View
    {
        if (!$request->user()) {
            return $this->signedOutPage(
                title: __('Reminders'),
                icon: 'bell_fill',
                heading: __('No Reminders'),
                description: __('Reminders are only available to registered Kurozora users.'),
            );
        }

        return to_route('profile.anime.reminders', $request->user());
    }
}
