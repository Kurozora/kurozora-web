<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Traits\Controller\ShowsSignedOutPage;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use ShowsSignedOutPage;

    /**
     * Show the signed-in user's notifications.
     *
     * @param Request $request
     *
     * @return Application|Factory|View
     */
    public function index(Request $request): Application|Factory|View
    {
        if (!$request->user()) {
            return $this->signedOutPage(
                title: __('Notifications'),
                icon: 'app_badge',
                heading: __('No Notifications'),
                description: __('Notifications are only available to registered Kurozora users.'),
                appArgument: 'notifications',
            );
        }

        return view('notifications.index', [
            'notifications' => $request->user()
                ->notifications()
                ->with(['notifiable', 'notifier'])
                ->latest()
                ->get(),
        ]);
    }
}
