<?php

namespace App\Http\Controllers\Web\Profile;

use App\Enums\MediaCollection;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreatePushSubscriptionRequest;
use App\Http\Requests\DeletePushSubscriptionRequest;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\LiveAction;
use App\Models\PushSubscription;
use App\Models\Season;
use App\Notifications\NewEpisode;
use App\Notifications\NewLiveActionEpisode;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\WebPushChannel;

class PushSubscriptionController extends Controller
{
    /**
     * Send release reminders to the browser while it stays signed in.
     *
     * @param CreatePushSubscriptionRequest $request
     *
     * @return Response
     */
    public function store(CreatePushSubscriptionRequest $request): Response
    {
        $data = $request->validated();
        $signIn = PushSubscription::signIn($request);

        $request->user()
            ->updatePushSubscription($data['endpoint'], $data['keys']['p256dh'], $data['keys']['auth'], $data['contentEncoding'])
            ->forceFill($signIn)
            ->save();

        $request->session()->put(PushSubscription::SESSION_KEY, ['endpoint' => $data['endpoint'], ...$signIn]);

        return response()->noContent();
    }

    /**
     * Stop sending release reminders to the browser.
     *
     * @param DeletePushSubscriptionRequest $request
     *
     * @return Response
     */
    public function destroy(DeletePushSubscriptionRequest $request): Response
    {
        $request->user()->deletePushSubscription($request->validated('endpoint'));
        $request->session()->forget(PushSubscription::SESSION_KEY);

        return response()->noContent();
    }

    /**
     * Send the browser a release reminder for the next episode the user is reminded about.
     *
     * @param Request $request
     *
     * @return Response
     */
    public function test(Request $request): Response
    {
        $user = $request->user();
        $subscription = $user->pushSubscriptions()
            ->where('endpoint', '=', $request->session()->get(PushSubscription::SESSION_KEY . '.endpoint'))
            ->first();

        if ($subscription === null) {
            Log::info('Test reminder skipped: the browser has no linked push subscription.');
            abort(404);
        }

        $remindedAnimeIDs = $user->reminders()
            ->where('remindable_type', '=', Anime::class)
            ->select('remindable_id');
        $episode = Episode::where('started_at', '>', now())
            ->whereIn('season_id', Season::withoutGlobalScopes()->whereIn('anime_id', $remindedAnimeIDs)->select('id'))
            ->orderBy('started_at')
            ->with(['media', 'anime' => fn ($query) => $query->with('media')])
            ->first();

        $liveAction = $episode !== null ? null : LiveAction::whereIn('id', $user->reminders()
            ->where('remindable_type', '=', LiveAction::class)
            ->select('remindable_id'))
            ->with('media')
            ->get()
            ->filter(fn (LiveAction $liveAction) => $liveAction->broadcast_date !== null)
            ->sortBy('broadcast_date')
            ->first();

        if ($episode === null && $liveAction === null) {
            Log::info('Test reminder skipped: no upcoming release is reminded.');
            return response()->noContent();
        }

        $anime = $episode?->anime;
        $notification = $liveAction !== null ? new NewLiveActionEpisode($liveAction, $liveAction->started_at->isFuture()) : new NewEpisode($episode->public_id, $episode->number, $anime->slug, $anime->translations()->whereNotNull('title')->pluck('title', 'locale')->all(), $anime->original_title, $anime->getFirstMediaFullUrl(MediaCollection::Poster()), $episode->getFirstMediaFullUrl(MediaCollection::Banner()));
        $reports = app(WebPushChannel::class)->send(Notification::route('WebPush', new EloquentCollection([$subscription])), $notification);

        foreach ($reports as $report) {
            Log::info('Test reminder handed to the push service.', [
                'push_service' => parse_url($report->getEndpoint(), PHP_URL_HOST),
                'status' => $report->getResponse()?->getStatusCode(),
                'reason' => $report->isSuccess() ? null : $report->getReason(),
            ]);
        }

        return response()->noContent();
    }
}
