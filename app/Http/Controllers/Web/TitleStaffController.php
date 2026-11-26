<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserLibraryKind;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Game;
use App\Models\Manga;
use App\Models\MediaStaff;
use App\Traits\Controller\ResolvesTitle;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TitleStaffController extends Controller
{
    use ResolvesTitle;

    /**
     * The staff roles listed in a meta description, most notable first.
     *
     * @var string[]
     */
    protected const array META_STAFF_ROLES = ['Original Creator', 'Story & Art', 'Story', 'Art', 'Director', 'Series Composition', 'Character Design', 'Music'];

    /**
     * Show the staff of a title.
     *
     * @param Request    $request
     * @param Anime|null $anime
     * @param Manga|null $manga
     * @param Game|null  $game
     *
     * @return Application|Factory|View
     */
    public function index(Request $request, ?Anime $anime = null, ?Manga $manga = null, ?Game $game = null): Application|Factory|View
    {
        $kind = $this->kind($request);
        $title = $this->title($request, $anime, $manga, $game)
            ->loadMissing(['media', 'translation']);

        return view('title.staff', $this->titleViewData($kind, $title) + [
            'mediaStaff' => $title->mediaStaff()
                ->with([
                    'person' => function ($query) {
                        $query->with(['media']);
                    },
                    'staffRole',
                ])
                ->paginate(25),
            'canonicalUrl' => match ($kind) {
                UserLibraryKind::Anime => route('anime.staff', $title),
                UserLibraryKind::Manga => route('manga.staff', $title),
                UserLibraryKind::Game => route('games.staff', $title),
            },
            'pageTitle' => __(':x Staff', ['x' => $title->title]),
            'metaDescription' => $this->metaDescription($title),
        ]);
    }

    /**
     * The meta description of a title's staff page.
     *
     * @param Anime|Manga|Game $title
     *
     * @return string
     */
    protected function metaDescription(Anime|Manga|Game $title): string
    {
        $staffNames = $this->nameList($title->mediaStaff()
            ->with(['person', 'staffRole'])
            ->whereHas('staffRole', function ($query) {
                $query->whereIn('name', self::META_STAFF_ROLES);
            })
            ->get()
            ->sortBy(fn (MediaStaff $mediaStaff) => array_search($mediaStaff->staffRole->name, self::META_STAFF_ROLES))
            ->unique('person_id')
            ->map(function (MediaStaff $mediaStaff) {
                if ($mediaStaff->person === null) {
                    return null;
                }

                return __(':x (:y)', ['x' => $mediaStaff->person->natural_name, 'y' => $mediaStaff->staffRole->name]);
            }));

        return $staffNames === ''
            ? __('Discover all staff of :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $title->title, 'y' => config('app.name')])
            : __('The staff of :x includes :y. See the full staff on :app.', ['x' => $title->title, 'y' => $staffNames, 'app' => config('app.name')]);
    }
}
