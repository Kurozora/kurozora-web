<?php

namespace App\Http\Controllers\Web;

use App\Enums\NotificationGrouping;
use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Traits\Controller\ShowsSignedOutPage;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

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

        $notifications = $request->user()
            ->notifications()
            ->with(['notifiable', 'notifier'])
            ->latest()
            ->get();

        return view('notifications.index', [
            'groupedNotifications' => $this->group($notifications, (int) $request->cookie('notification_grouping')),
        ]);
    }

    /**
     * Show the banner of one of the signed-in user's notifications.
     *
     * @param Request $request
     * @param string  $notification
     *
     * @return Application|Factory|View
     */
    public function banner(Request $request, string $notification): Application|Factory|View
    {
        return view('notifications.banner', [
            'notification' => $request->user()
                ->notifications()
                ->with(['notifiable', 'notifier'])
                ->findOrFail($notification),
        ]);
    }

    /**
     * The notifications in sections keyed by their title.
     *
     * @param Collection $notifications
     * @param int        $grouping
     *
     * @return Collection
     */
    private function group(Collection $notifications, int $grouping): Collection
    {
        return match ($grouping) {
            NotificationGrouping::ByType => $notifications
                ->groupBy(fn (Notification $notification) => $notification->localized_type)
                ->sortKeys(),
            NotificationGrouping::Off => $notifications->groupBy(fn () => ''),
            default => $notifications->groupBy(fn (Notification $notification) => $this->ageTitle($notification->created_at)),
        };
    }

    /**
     * The section title for notifications from around the given date.
     *
     * @param CarbonInterface $date
     *
     * @return string
     */
    private function ageTitle(CarbonInterface $date): string
    {
        $localDate = $date->copy()->inUserTimezone();
        $today = now()->inUserTimezone()->startOfDay();

        return match (true) {
            $localDate->gt(now()->subHour()) => __('Recent'),
            $localDate->gte($today) => __('Earlier Today'),
            $localDate->gte($today->copy()->subDay()) => __('Yesterday'),
            $localDate->gte($today->copy()->subDays(6)) => str($localDate->dayName)->ucfirst()->toString(),
            default => str($localDate->diffForHumans())->ucfirst()->toString(),
        };
    }
}
