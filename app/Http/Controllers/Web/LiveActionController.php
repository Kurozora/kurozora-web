<?php

namespace App\Http\Controllers\Web;

use App\Enums\MediaCollection;
use App\Enums\Status;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Events\ModelViewed;
use App\Http\Controllers\Controller;
use App\Models\LiveAction;
use App\Models\UserLibrary;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;

class LiveActionController extends Controller
{
    /**
     * Show a live action's page.
     *
     * @param Request    $request
     * @param LiveAction $liveAction
     *
     * @return Application|Factory|View
     */
    public function show(Request $request, LiveAction $liveAction): Application|Factory|View
    {
        ModelViewed::dispatch($liveAction, $request->ip());

        $user = $request->user();

        $liveAction->loadMissing([
            'genres',
            'media',
            'mediaStat',
            'mediaLanguages',
            'mediaProviders.provider.media',
            'themes',
            'translation',
            'studios' => function (BelongsToMany $query) {
                $query->withoutGlobalScopes()
                    ->orderByRaw('CASE WHEN is_studio = true THEN 0 ELSE 1 END')
                    ->limit(1);
            },
        ])
            ->loadSupportedLanguagesCount();

        if ($user !== null) {
            $liveAction->loadMissing(['mediaRatings' => function ($query) use ($user) {
                $query->where('user_id', '=', $user->id);
            }])
                ->loadExists([
                    'favoriters as isFavorited' => function ($query) use ($user) {
                        $query->where('user_id', '=', $user->id);
                    },
                    'reminderers as isReminded' => function ($query) use ($user) {
                        $query->where('user_id', '=', $user->id);
                    },
                ]);
            $liveAction->setRelation('library', UserLibrary::where([
                ['trackable_type', '=', $liveAction->getMorphClass()],
                ['trackable_id', '=', $liveAction->id],
                ['user_id', '=', $user->id],
            ])->get());
        } else {
            $liveAction->setRelation('library', collect());
            $liveAction->setRelation('mediaRatings', collect());
        }

        return view('live-action.details', [
            'liveAction' => $liveAction,
            'kind' => UserLibraryKind::LiveAction,
            'studio' => $liveAction->studios->first(),
            'userRating' => $liveAction->mediaRatings,
            'isTracking' => $liveAction->library->isNotEmpty(),
            'isFavorited' => (bool) $liveAction->isFavorited,
            'isReminded' => (bool) $liveAction->isReminded,
            'addToLibraryStatus' => $user !== null && $liveAction->library->isEmpty()
                ? UserLibraryStatus::fromSlug($request->string('add_to_library')->toString())
                : null,
            'reviewBoxID' => str()->random(20),
            'ratingRestriction' => $user === null ? null : $liveAction->ratingRestriction(isTracking: $liveAction->library->isNotEmpty()),
            'bannerUrl' => $liveAction->getFirstMediaFullUrl(MediaCollection::Banner())
                ?? $liveAction->getFirstMediaFullUrl(MediaCollection::Poster())
                ?? asset('images/placeholders/anime_banner.webp'),
            'hasUpcomingBroadcast' => $liveAction->status_id !== Status::LiveActionFinishedAiring && !empty($liveAction->broadcast_date),
            'metaDescription' => $this->metaDescription($liveAction),
            'schema' => $liveAction->toSchemaOrg(),
        ]);
    }

    /**
     * The meta description of a live action's page.
     *
     * @param LiveAction $liveAction
     *
     * @return string
     */
    protected function metaDescription(LiveAction $liveAction): string
    {
        $facts = [];

        if ($liveAction->episode_count > 1) {
            $facts[] = trans_choice('{1} :x episode|[2,*] :x episodes', $liveAction->episode_count, ['x' => $liveAction->episode_count]);
        }

        if ($year = $liveAction->started_at?->year) {
            $facts[] = $year;
        }

        if ($liveAction->mediaStat?->rating_average > 0) {
            $facts[] = __('Rated :x out of 5', ['x' => number_format($liveAction->mediaStat->rating_average, 1)]);
        }

        $summary = array_filter([
            implode(' · ', $facts),
            $liveAction->synopsis ?: __('Track :x, rate it and read what other fans think on :app.', ['x' => $liveAction->title, 'app' => config('app.name')]),
        ]);

        return implode(' — ', $summary);
    }
}
