<?php

namespace App\Http\Controllers\Web;

use App\Enums\ScheduleKind;
use App\Enums\SeasonOfYear;
use App\Enums\TitleType;
use App\Enums\UserLibraryKind;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Platform;
use App\Models\Song;
use App\Models\Studio;
use App\Models\User;
use App\View\Components\AnimeSeasonsSection;
use App\View\Components\Browse\SeasonsSection;
use App\View\Components\CastSection;
use App\View\Components\Character\MediaSection as CharacterMediaSection;
use App\View\Components\Chart\Section as ChartSection;
use App\View\Components\Episode\RecentlyWatchedEpisodes;
use App\View\Components\Episode\SuggestedEpisodes;
use App\View\Components\Episode\ViewingsSection;
use App\View\Components\Feed\PostList as PostList;
use App\View\Components\MoreByStudioSection;
use App\View\Components\Person\MediaSection as PersonMediaSection;
use App\View\Components\Platform\MediaSection as PlatformMediaSection;
use App\View\Components\RelationsSection;
use App\View\Components\Sections\Reviews as ReviewsSection;
use App\View\Components\Sections\Schedule as ScheduleSection;
use App\View\Components\Song\MediaSection as SongMediaSection;
use App\View\Components\SongsSection;
use App\View\Components\StaffSection;
use App\View\Components\Studio\MediaSection as StudioMediaSection;
use App\View\Components\StudiosSection;
use App\View\Components\User\BannerImage;
use App\View\Components\User\ProfileImage;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Component;

class SectionController extends Controller
{
    /**
     * Render a section of an anime page.
     *
     * @param Request $request
     * @param Anime   $anime
     * @param string  $section
     *
     * @return Response
     */
    public function anime(Request $request, Anime $anime, string $section): Response
    {
        return $this->render(match ($section) {
            'seasons' => new AnimeSeasonsSection($anime),
            'cast' => new CastSection(UserLibraryKind::Anime, $anime),
            'staff' => new StaffSection(UserLibraryKind::Anime, $anime),
            'songs' => new SongsSection(UserLibraryKind::Anime, $anime),
            'studios' => new StudiosSection(UserLibraryKind::Anime, $anime),
            'more-by-studio' => new MoreByStudioSection(UserLibraryKind::Anime, $anime, $this->requestedStudio($request)),
            'related-anime' => new RelationsSection(UserLibraryKind::Anime, UserLibraryKind::Anime, $anime),
            'related-manga' => new RelationsSection(UserLibraryKind::Anime, UserLibraryKind::Manga, $anime),
            'related-games' => new RelationsSection(UserLibraryKind::Anime, UserLibraryKind::Game, $anime),
            'related-live-action' => new RelationsSection(UserLibraryKind::Anime, UserLibraryKind::LiveAction, $anime),
            'reviews' => new ReviewsSection($anime, $this->requestedReviewBox($request)),
        });
    }

    /**
     * Render a section of a manga page.
     *
     * @param Request $request
     * @param Manga   $manga
     * @param string  $section
     *
     * @return Response
     */
    public function manga(Request $request, Manga $manga, string $section): Response
    {
        return $this->render(match ($section) {
            'cast' => new CastSection(UserLibraryKind::Manga, $manga),
            'staff' => new StaffSection(UserLibraryKind::Manga, $manga),
            'studios' => new StudiosSection(UserLibraryKind::Manga, $manga),
            'more-by-studio' => new MoreByStudioSection(UserLibraryKind::Manga, $manga, $this->requestedStudio($request)),
            'related-manga' => new RelationsSection(UserLibraryKind::Manga, UserLibraryKind::Manga, $manga),
            'related-anime' => new RelationsSection(UserLibraryKind::Manga, UserLibraryKind::Anime, $manga),
            'related-games' => new RelationsSection(UserLibraryKind::Manga, UserLibraryKind::Game, $manga),
            'related-live-action' => new RelationsSection(UserLibraryKind::Manga, UserLibraryKind::LiveAction, $manga),
            'reviews' => new ReviewsSection($manga, $this->requestedReviewBox($request)),
        });
    }

    /**
     * Render a section of a game page.
     *
     * @param Request $request
     * @param Game    $game
     * @param string  $section
     *
     * @return Response
     */
    public function game(Request $request, Game $game, string $section): Response
    {
        return $this->render(match ($section) {
            'cast' => new CastSection(UserLibraryKind::Game, $game),
            'staff' => new StaffSection(UserLibraryKind::Game, $game),
            'songs' => new SongsSection(UserLibraryKind::Game, $game),
            'studios' => new StudiosSection(UserLibraryKind::Game, $game),
            'more-by-studio' => new MoreByStudioSection(UserLibraryKind::Game, $game, $this->requestedStudio($request)),
            'related-games' => new RelationsSection(UserLibraryKind::Game, UserLibraryKind::Game, $game),
            'related-anime' => new RelationsSection(UserLibraryKind::Game, UserLibraryKind::Anime, $game),
            'related-manga' => new RelationsSection(UserLibraryKind::Game, UserLibraryKind::Manga, $game),
            'related-live-action' => new RelationsSection(UserLibraryKind::Game, UserLibraryKind::LiveAction, $game),
            'reviews' => new ReviewsSection($game, $this->requestedReviewBox($request)),
        });
    }

    /**
     * Render a section of a live action page.
     *
     * @param Request    $request
     * @param LiveAction $liveAction
     * @param string     $section
     *
     * @return Response
     */
    public function liveAction(Request $request, LiveAction $liveAction, string $section): Response
    {
        return $this->render(match ($section) {
            'cast' => new CastSection(UserLibraryKind::LiveAction, $liveAction),
            'staff' => new StaffSection(UserLibraryKind::LiveAction, $liveAction),
            'songs' => new SongsSection(UserLibraryKind::LiveAction, $liveAction),
            'studios' => new StudiosSection(UserLibraryKind::LiveAction, $liveAction),
            'more-by-studio' => new MoreByStudioSection(UserLibraryKind::LiveAction, $liveAction, $this->requestedStudio($request)),
            'related-live-action' => new RelationsSection(UserLibraryKind::LiveAction, UserLibraryKind::LiveAction, $liveAction),
            'related-anime' => new RelationsSection(UserLibraryKind::LiveAction, UserLibraryKind::Anime, $liveAction),
            'related-manga' => new RelationsSection(UserLibraryKind::LiveAction, UserLibraryKind::Manga, $liveAction),
            'related-games' => new RelationsSection(UserLibraryKind::LiveAction, UserLibraryKind::Game, $liveAction),
            'reviews' => new ReviewsSection($liveAction, $this->requestedReviewBox($request)),
        });
    }

    /**
     * Render a section of a character page.
     *
     * @param Request   $request
     * @param Character $character
     * @param string    $section
     *
     * @return Response
     */
    public function character(Request $request, Character $character, string $section): Response
    {
        return $this->render(match ($section) {
            'anime' => new CharacterMediaSection($character, Anime::class),
            'episodes' => new CharacterMediaSection($character, Episode::class),
            'people' => new CharacterMediaSection($character, Person::class),
            'manga' => new CharacterMediaSection($character, Manga::class),
            'games' => new CharacterMediaSection($character, Game::class),
            'live-action' => new CharacterMediaSection($character, LiveAction::class),
            'songs' => new CharacterMediaSection($character, Song::class),
            'reviews' => new ReviewsSection($character, $this->requestedReviewBox($request)),
        });
    }

    /**
     * Render a section of a person page.
     *
     * @param Request $request
     * @param Person  $person
     * @param string  $section
     *
     * @return Response
     */
    public function person(Request $request, Person $person, string $section): Response
    {
        return $this->render(match ($section) {
            'anime' => new PersonMediaSection($person, Anime::class),
            'characters' => new PersonMediaSection($person, Character::class),
            'episodes' => new PersonMediaSection($person, Episode::class),
            'manga' => new PersonMediaSection($person, Manga::class),
            'games' => new PersonMediaSection($person, Game::class),
            'live-action' => new PersonMediaSection($person, LiveAction::class),
            'songs' => new PersonMediaSection($person, Song::class),
            'reviews' => new ReviewsSection($person, $this->requestedReviewBox($request)),
        });
    }

    /**
     * Render a section of a studio page.
     *
     * @param Request $request
     * @param Studio  $studio
     * @param string  $section
     *
     * @return Response
     */
    public function studio(Request $request, Studio $studio, string $section): Response
    {
        return $this->render(match ($section) {
            'anime' => new StudioMediaSection($studio, Anime::class),
            'manga' => new StudioMediaSection($studio, Manga::class),
            'games' => new StudioMediaSection($studio, Game::class),
            'live-action' => new StudioMediaSection($studio, LiveAction::class),
            'reviews' => new ReviewsSection($studio, $this->requestedReviewBox($request)),
        });
    }

    /**
     * Render a section of a platform page.
     *
     * @param Platform $platform
     * @param string   $section
     *
     * @return Response
     */
    public function platform(Platform $platform, string $section): Response
    {
        return $this->render(match ($section) {
            'games' => new PlatformMediaSection($platform, Game::class),
        });
    }

    /**
     * Render a section of a profile page.
     *
     * @param User   $user
     * @param string $section
     *
     * @return Response
     */
    public function profile(User $user, string $section): Response
    {
        return $this->render(match ($section) {
            'banner-image' => new BannerImage($user, true),
            'profile-image' => new ProfileImage($user, true),
        });
    }

    /**
     * Render a section of the up-next page.
     *
     * @param string $section
     *
     * @return Response
     */
    public function upNext(string $section): Response
    {
        return $this->render(match ($section) {
            'recently-watched' => new RecentlyWatchedEpisodes,
        });
    }

    /**
     * Render the posts newer than the given id, or count them.
     *
     * @param Request $request
     *
     * @return JsonResponse|Response
     */
    public function feed(Request $request): JsonResponse|Response
    {
        $after = $request->integer('after') ?: null;
        $following = $request->query('tab') === 'following';

        if ($request->wantsJson()) {
            return response()->json([
                'count' => PostList::query($following)
                    ->when($after !== null, fn ($query) => $query->where('id', '>', $after))
                    ->count(),
            ]);
        }

        return $this->render(new PostList(
            after: $after,
            fragment: true,
            following: $following
        ));
    }

    /**
     * Render a section of a song page.
     *
     * @param Request $request
     * @param Song    $song
     * @param string  $section
     *
     * @return Response
     */
    public function song(Request $request, Song $song, string $section): Response
    {
        return $this->render(match ($section) {
            'anime' => new SongMediaSection($song, Anime::class),
            'games' => new SongMediaSection($song, Game::class),
            'live-action' => new SongMediaSection($song, LiveAction::class),
            'reviews' => new ReviewsSection($song, $this->requestedReviewBox($request)),
        });
    }

    /**
     * Render a section of an episode page.
     *
     * @param Request $request
     * @param Episode $episode
     * @param string  $section
     *
     * @return Response
     */
    public function episode(Request $request, Episode $episode, string $section): Response
    {
        return $this->render(match ($section) {
            'cast' => new CastSection(UserLibraryKind::Anime, $episode),
            'staff' => new StaffSection(UserLibraryKind::Anime, $episode),
            'reviews' => new ReviewsSection($episode, $this->requestedReviewBox($request)),
            'suggested-episodes' => new SuggestedEpisodes($episode, route('episodes.section', [$episode, 'suggested-episodes'], false)),
            'viewings' => new ViewingsSection($episode),
        });
    }

    /**
     * Render a day of the schedule page.
     *
     * @param Request $request
     *
     * @return Response
     */
    public function schedule(Request $request): Response
    {
        $kind = ScheduleKind::fromType($request->string('type')->toString());
        $date = Carbon::createFromFormat('Y-m-d', $request->string('date', today()->toDateString())->toString()) ?? now();

        return $this->render(new ScheduleSection($kind, $date));
    }

    /**
     * Render a chart of the charts page.
     *
     * @param string $chart
     *
     * @return Response
     */
    public function chart(string $chart): Response
    {
        return $this->render(new ChartSection($chart));
    }

    /**
     * Render a media type's section of a season browse page.
     *
     * @param Request $request
     * @param string  $year
     * @param string  $season
     * @param int     $kind
     *
     * @return Response
     */
    public function browseSeason(Request $request, string $year, string $season, int $kind): Response
    {
        return $this->render(new SeasonsSection(
            $kind,
            TitleType::coerce($request->integer('mediaType')) ?? abort(404),
            SeasonOfYear::fromKey(str($season)->ucfirst())->value,
            (int) $year,
        ));
    }

    /**
     * The studio named in the request.
     *
     * @param Request $request
     *
     * @return Studio
     */
    protected function requestedStudio(Request $request): Studio
    {
        return Studio::findOrFail($request->integer('studio'));
    }

    /**
     * The id of the review box named in the request.
     *
     * @param Request $request
     *
     * @return string|null
     */
    protected function requestedReviewBox(Request $request): ?string
    {
        $reviewBox = $request->string('reviewBox')->value();

        return $reviewBox === '' ? null : $reviewBox;
    }

    /**
     * Render the component as a page fragment.
     *
     * @param Component $component
     *
     * @return Response
     */
    protected function render(Component $component): Response
    {
        return response($component->shouldRender() ? Blade::renderComponent($component) : '');
    }
}
