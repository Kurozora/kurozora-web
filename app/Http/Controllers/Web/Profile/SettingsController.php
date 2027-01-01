<?php

namespace App\Http\Controllers\Web\Profile;

use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\LibraryEmbed;
use App\Models\Manga;
use App\Models\User;
use App\Support\OrderOptions;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    /**
     * Show the list of settings.
     *
     * @return Application|Factory|View
     */
    public function index(): Application|Factory|View
    {
        return view('profile.settings.index');
    }

    /**
     * Show the display settings.
     *
     * @return Application|Factory|View
     */
    public function display(): Application|Factory|View
    {
        return view('profile.settings.display');
    }

    /**
     * Show the appearance schedule settings.
     *
     * @return Application|Factory|View
     */
    public function displaySchedule(): Application|Factory|View
    {
        return view('profile.settings.display-schedule');
    }

    /**
     * Show the account settings of the signed-in user.
     *
     * @param Request $request
     *
     * @return Application|Factory|View
     */
    public function account(Request $request): Application|Factory|View
    {
        return view('profile.settings.account', [
            'user' => $request->user()->loadMissing(['parent', 'settings']),
        ]);
    }

    /**
     * Show the personal information settings of the signed-in user.
     *
     * @return Application|Factory|View
     */
    public function accountPersonalInformation(): Application|Factory|View
    {
        return view('profile.settings.account.personal-information');
    }

    /**
     * Show the rating style settings of the signed-in user.
     *
     * @param Request $request
     *
     * @return Application|Factory|View
     */
    public function accountRatingStyle(Request $request): Application|Factory|View
    {
        return view('profile.settings.account.rating-style', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Show the password settings of the signed-in user.
     *
     * @return Application|Factory|View
     */
    public function accountPassword(): Application|Factory|View
    {
        return view('profile.settings.account.password');
    }

    /**
     * Show the passkey settings of the signed-in user.
     *
     * @return Application|Factory|View
     */
    public function accountPasskeys(): Application|Factory|View
    {
        return view('profile.settings.account.passkeys');
    }

    /**
     * Show the two-factor authentication settings of the signed-in user.
     *
     * @return Application|Factory|View
     */
    public function accountTwoFactorAuthentication(): Application|Factory|View
    {
        return view('profile.settings.account.two-factor-authentication');
    }

    /**
     * Show the Sign in with Apple settings of the signed-in user.
     *
     * @param Request $request
     *
     * @return Application|Factory|View|RedirectResponse
     */
    public function accountSignInWithApple(Request $request): Application|Factory|View|RedirectResponse
    {
        if ($request->user()->siwa_id !== null) {
            return to_route('profile.settings.account');
        }

        return view('profile.settings.account.sign-in-with-apple');
    }

    /**
     * Show the Patreon settings of the signed-in user.
     *
     * @return Application|Factory|View
     */
    public function accountPatreon(): Application|Factory|View
    {
        return view('profile.settings.account.patreon');
    }

    /**
     * Show the Discord settings of the signed-in user.
     *
     * @return Application|Factory|View
     */
    public function accountDiscord(): Application|Factory|View
    {
        return view('profile.settings.account.discord');
    }

    /**
     * Show the family settings of the signed-in user.
     *
     * @param Request $request
     *
     * @return Application|Factory|View|RedirectResponse
     */
    public function family(Request $request): Application|Factory|View|RedirectResponse
    {
        if ($request->user()->parent_id !== null) {
            return to_route('profile.settings.account');
        }

        return view('profile.settings.family');
    }

    /**
     * Show the account settings of a child account.
     *
     * @param Request $request
     * @param User    $user
     *
     * @return Application|Factory|View|RedirectResponse
     */
    public function user(Request $request, User $user): Application|Factory|View|RedirectResponse
    {
        if ($user->is($request->user()) || $request->user()->cannot('view_settings', $user)) {
            return to_route('profile.settings.account');
        }

        return view('profile.settings.account', [
            'user' => $user->loadMissing(['parent', 'settings']),
        ]);
    }

    /**
     * Show the rating style settings of a child account.
     *
     * @param Request $request
     * @param User    $user
     *
     * @return Application|Factory|View|RedirectResponse
     */
    public function userRatingStyle(Request $request, User $user): Application|Factory|View|RedirectResponse
    {
        if ($user->is($request->user())) {
            return to_route('profile.settings.account.rating-style');
        }

        if ($request->user()->cannot('view_settings', $user)) {
            return to_route('profile.settings.account');
        }

        return view('profile.settings.account.rating-style', [
            'user' => $user,
        ]);
    }

    /**
     * Show the motion settings.
     *
     * @return Application|Factory|View
     */
    public function motion(): Application|Factory|View
    {
        return view('profile.settings.motion');
    }

    /**
     * Show the music settings.
     *
     * @return Application|Factory|View
     */
    public function music(): Application|Factory|View
    {
        return view('profile.settings.music');
    }

    /**
     * Show the library settings.
     *
     * @return Application|Factory|View
     */
    public function library(): Application|Factory|View
    {
        $statuses = [
            UserLibraryStatus::InProgress,
            UserLibraryStatus::Planning,
            UserLibraryStatus::Completed,
            UserLibraryStatus::OnHold,
            UserLibraryStatus::Dropped,
            UserLibraryStatus::Interested,
            UserLibraryStatus::Ignored,
        ];

        return view('profile.settings.library', [
            'libraryKinds' => [
                UserLibraryKind::Anime => [
                    'title' => __('Anime'),
                    'statuses' => collect($statuses)->mapWithKeys(fn (int $status) => [$status => UserLibraryStatus::getAnimeDescription($status)]),
                    'orders' => $this->libraryOrders(Anime::class),
                ],
                UserLibraryKind::Manga => [
                    'title' => __('Manga'),
                    'statuses' => collect($statuses)->mapWithKeys(fn (int $status) => [$status => UserLibraryStatus::getMangaDescription($status)]),
                    'orders' => $this->libraryOrders(Manga::class),
                ],
                UserLibraryKind::Novel => [
                    'title' => __('Novels'),
                    'statuses' => collect($statuses)->mapWithKeys(fn (int $status) => [$status => UserLibraryStatus::getMangaDescription($status)]),
                    'orders' => $this->libraryOrders(Manga::class),
                ],
                UserLibraryKind::Game => [
                    'title' => __('Games'),
                    'statuses' => collect($statuses)->mapWithKeys(fn (int $status) => [$status => UserLibraryStatus::getGameDescription($status)]),
                    'orders' => $this->libraryOrders(Game::class),
                ],
                UserLibraryKind::LiveAction => [
                    'title' => __('Live Action'),
                    'statuses' => collect($statuses)->mapWithKeys(fn (int $status) => [$status => UserLibraryStatus::getAnimeDescription($status)]),
                    'orders' => $this->libraryOrders(LiveAction::class),
                ],
            ],
        ]);
    }

    /**
     * The orders a library list can default to.
     *
     * @param string $modelClass
     *
     * @return array[]
     */
    protected function libraryOrders(string $modelClass): array
    {
        return auth()->check() ? OrderOptions::library($modelClass) : $modelClass::webSearchOrders();
    }

    /**
     * Show the library tracking settings.
     *
     * @return Application|Factory|View
     */
    public function libraryTracking(): Application|Factory|View
    {
        return view('profile.settings.library-tracking');
    }

    /**
     * Show the library import settings.
     *
     * @return Application|Factory|View
     */
    public function libraryImport(): Application|Factory|View
    {
        return view('profile.settings.library-import');
    }

    /**
     * Show the library delete settings.
     *
     * @return Application|Factory|View
     */
    public function libraryDelete(): Application|Factory|View
    {
        return view('profile.settings.library-delete');
    }

    /**
     * Show the settings of one of the user's library embeds.
     *
     * @param LibraryEmbed $libraryEmbed
     *
     * @return Application|Factory|View
     */
    public function libraryEmbed(LibraryEmbed $libraryEmbed): Application|Factory|View
    {
        abort_unless($libraryEmbed->user_id === auth()->id(), 404);

        return view('profile.settings.library-embed', [
            'libraryEmbed' => $libraryEmbed,
        ]);
    }

    /**
     * Show the notification settings.
     *
     * @return Application|Factory|View
     */
    public function notifications(): Application|Factory|View
    {
        return view('profile.settings.notifications');
    }

    /**
     * Show the reminder settings.
     *
     * @return Application|Factory|View
     */
    public function reminders(): Application|Factory|View
    {
        return view('profile.settings.reminders');
    }

    /**
     * Show the calendar apps the signed-in user can subscribe to their reminders from.
     *
     * @param Request $request
     *
     * @return Application|Factory|View|RedirectResponse
     */
    public function remindersSubscription(Request $request): Application|Factory|View|RedirectResponse
    {
        if (!$request->user()->is_subscribed) {
            return to_route('profile.settings.reminders');
        }

        $subscriptionURL = str(route('api.me.reminders.download'))
            ->replaceMatches('/^https?:/', 'webcal:')
            ->toString();

        return view('profile.settings.reminders-subscription', [
            'subscriptionURL' => $subscriptionURL,
            'calendarApps' => [
                [
                    'title' => __('Calendar'),
                    'brand' => 'apple-calendar.webp',
                    'url' => $subscriptionURL,
                    'opensInNewTab' => false,
                ],
                [
                    'title' => 'Fantastical',
                    'brand' => 'fantastical.webp',
                    'url' => 'x-fantastical3://addcalendar?' . http_build_query(['url' => $subscriptionURL]),
                    'opensInNewTab' => false,
                ],
                [
                    'title' => 'Google Calendar',
                    'brand' => 'google-calendar.webp',
                    'url' => 'https://calendar.google.com/calendar/r?' . http_build_query(['cid' => $subscriptionURL]),
                    'opensInNewTab' => true,
                ],
                [
                    'title' => 'Outlook',
                    'brand' => 'outlook.webp',
                    'url' => 'https://outlook.live.com/calendar/0/addfromweb?' . http_build_query(['url' => $subscriptionURL, 'name' => config('app.name')]),
                    'opensInNewTab' => true,
                ],
                [
                    'title' => 'Proton Calendar',
                    'brand' => 'proton-calendar.webp',
                    'url' => 'protoncalendar://',
                    'opensInNewTab' => false,
                ],
                [
                    'title' => 'Yahoo Calendar',
                    'brand' => 'yahoo-mail.webp',
                    'url' => 'https://calendar.yahoo.com/?' . http_build_query(['v' => 60, 'view' => 'cal', 'type' => 24, 'url' => $subscriptionURL]),
                    'opensInNewTab' => true,
                ],
            ],
        ]);
    }

    /**
     * Show the privacy settings.
     *
     * @return Application|Factory|View
     */
    public function privacy(): Application|Factory|View
    {
        return view('profile.settings.privacy');
    }

    /**
     * Show the contribution pages of the signed-in user.
     *
     * @param Request $request
     *
     * @return Application|Factory|View
     */
    public function contributions(Request $request): Application|Factory|View
    {
        if (!$request->user()->hasMoreContributionPages()) {
            return $this->yourContributions($request);
        }

        return view('profile.settings.contributions');
    }

    /**
     * Show the changes the signed-in user suggested to the catalog.
     *
     * @param Request $request
     *
     * @return Application|Factory|View
     */
    public function yourContributions(Request $request): Application|Factory|View
    {
        return view('profile.settings.your-contributions', [
            'hasMoreContributionPages' => $request->user()->hasMoreContributionPages(),
        ]);
    }
}
