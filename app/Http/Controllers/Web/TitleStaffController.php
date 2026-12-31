<?php

namespace App\Http\Controllers\Web;

use App\Enums\StaffRole;
use App\Enums\UserLibraryKind;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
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
    protected const array META_STAFF_ROLES = [StaffRole::OriginalCreator, StaffRole::StoryAndArt, StaffRole::Story, StaffRole::Art, StaffRole::Director, StaffRole::SeriesComposition, StaffRole::CharacterDesign, StaffRole::Music];

    /**
     * Show the staff of a title.
     *
     * @param Request         $request
     * @param Anime|null      $anime
     * @param Manga|null      $manga
     * @param Game|null       $game
     * @param LiveAction|null $liveAction
     *
     * @return Application|Factory|View
     */
    public function index(Request $request, ?Anime $anime = null, ?Manga $manga = null, ?Game $game = null, ?LiveAction $liveAction = null): Application|Factory|View
    {
        $kind = $this->kind($request);
        $title = $this->title($request, $anime, $manga, $game, $liveAction)
            ->loadMissing(['media', 'translation']);

        return view('title.staff', $this->titleViewData($kind, $title) + [
            'canonicalUrl' => match ($kind) {
                UserLibraryKind::Anime => route('anime.staff', $title),
                UserLibraryKind::Manga => route('manga.staff', $title),
                UserLibraryKind::Novel => route('novels.staff', $title),
                UserLibraryKind::Game => route('games.staff', $title),
                UserLibraryKind::LiveAction => route('live-action.staff', $title),
            },
            'pageTitle' => __(':x Staff', ['x' => $title->title]),
            'metaDescription' => $this->metaDescription($title),
        ]);
    }

    /**
     * The meta description of a title's staff page.
     *
     * @param Anime|Manga|Game|LiveAction $title
     *
     * @return string
     */
    protected function metaDescription(Anime|Manga|Game|LiveAction $title): string
    {
        $staffNames = $this->nameList($title->mediaStaff()
            ->with(['person'])
            ->whereIn('staff_role_id', self::META_STAFF_ROLES)
            ->get()
            ->sortBy(fn (MediaStaff $mediaStaff) => array_search($mediaStaff->staff_role_id, self::META_STAFF_ROLES))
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
