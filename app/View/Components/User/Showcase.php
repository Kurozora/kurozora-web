<?php

namespace App\View\Components\User;

use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\User;
use App\Services\ProfileShowcaseService;
use App\Services\TasteMatchService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class Showcase extends Component
{
    /**
     * The user the showcase belongs to.
     *
     * @var User $user
     */
    public User $user;

    /**
     * The titles on the shelf.
     *
     * @var Collection $favorites
     */
    public Collection $favorites;

    /**
     * Whether the shelf shows the titles rated highest.
     *
     * @var bool $showsHighestRated
     */
    public bool $showsHighestRated;

    /**
     * The titles the user has in common with the viewer.
     *
     * @var Collection $inCommon
     */
    public Collection $inCommon;

    /**
     * What the user has in common with the viewer in one sentence.
     *
     * @var string $inCommonSummary
     */
    public string $inCommonSummary;

    /**
     * The totals of the library keyed by library kind.
     *
     * @var array $tracking
     */
    public array $tracking;

    /**
     * The library kind the totals show first.
     *
     * @var int $trackingKind
     */
    public int $trackingKind;

    /**
     * The library kind of the titles in progress.
     *
     * @var int $inProgressKind
     */
    public int $inProgressKind;

    /**
     * The titles in progress.
     *
     * @var Collection $inProgress
     */
    public Collection $inProgress;

    /**
     * The number of watched episodes keyed by anime.
     *
     * @var Collection $watchedCounts
     */
    public Collection $watchedCounts;

    /**
     * The achievements in the row.
     *
     * @var Collection $achievements
     */
    public Collection $achievements;

    /**
     * Create a new component instance.
     *
     * @param User $user
     */
    public function __construct(User $user)
    {
        $showcase = new ProfileShowcaseService($user, auth()->user());
        $inProgress = $showcase->inProgress();
        $favorites = $showcase->favorites();
        $tasteMatch = new TasteMatchService($user, auth()->user());

        $this->user = $user;
        $this->inCommon = $tasteMatch->hasMatch() ? $tasteMatch->shelf() : collect();
        $this->inCommonSummary = $tasteMatch->summary();
        $this->showsHighestRated = $favorites->isEmpty();
        $this->favorites = $this->showsHighestRated ? $showcase->highestRated() : $favorites;
        $this->tracking = $showcase->tracking();
        $this->trackingKind = collect($this->tracking)
            ->filter(fn (array $totals) => !empty($totals['statuses']))
            ->keys()
            ->first() ?? UserLibraryKind::Anime;
        $this->inProgressKind = $inProgress['kind'];
        $this->inProgress = $inProgress['titles'];
        $this->watchedCounts = $inProgress['watchedCounts'];
        $this->achievements = $showcase->achievements();
    }

    /**
     * Get the view that represents the component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('components.user.showcase');
    }

    /**
     * The library kind of a title.
     *
     * @param Anime|Manga|Game|LiveAction $title
     *
     * @return int
     */
    public function kind(Anime|Manga|Game|LiveAction $title): int
    {
        return ProfileShowcaseService::kind($title);
    }

    /**
     * The URL of every title on the shelf.
     *
     * @return string
     */
    public function shelfUrl(): string
    {
        if ($this->showsHighestRated) {
            return route('profile.ratings', $this->user);
        }

        return match ($this->kind($this->favorites->first())) {
            UserLibraryKind::Manga => route('profile.manga.favorites', $this->user),
            UserLibraryKind::Novel => route('profile.novels.favorites', $this->user),
            UserLibraryKind::Game => route('profile.games.favorites', $this->user),
            UserLibraryKind::LiveAction => route('profile.live-action.favorites', $this->user),
            default => route('profile.anime.favorites', $this->user),
        };
    }

    /**
     * The URL of every title in progress.
     *
     * @return string
     */
    public function inProgressUrl(): string
    {
        return $this->libraryUrl($this->inProgressKind, UserLibraryStatus::InProgress);
    }

    /**
     * The URL of a list in the user's library.
     *
     * @param int $kind
     * @param int $status
     *
     * @return string
     */
    public function libraryUrl(int $kind, int $status): string
    {
        $parameters = [$this->user, 'status' => strtolower(UserLibraryStatus::getKindDescription($kind, $status))];

        return match ($kind) {
            UserLibraryKind::Manga => route('profile.manga.library', $parameters),
            UserLibraryKind::Novel => route('profile.novels.library', $parameters),
            UserLibraryKind::Game => route('profile.games.library', $parameters),
            UserLibraryKind::LiveAction => route('profile.live-action.library', $parameters),
            default => route('profile.anime.library', $parameters),
        };
    }

    /**
     * The progress of a title in progress.
     *
     * @param Anime|Manga|Game|LiveAction $title
     *
     * @return string
     */
    public function progress(Anime|Manga|Game|LiveAction $title): string
    {
        if ($title instanceof Manga && $title->chapter_count > 0) {
            return __(':x Chapters', ['x' => number_format($title->chapter_count)]);
        }

        if ($title instanceof LiveAction && $title->episode_count > 1) {
            return __(':x Episodes', ['x' => number_format($title->episode_count)]);
        }

        if (!$title instanceof Anime) {
            return localized_list($title->genres->pluck('name')->take(3));
        }

        $watchedCount = number_format($this->watchedCounts[$title->id] ?? 0);

        return $title->episode_count > 0
            ? __('Episode :x of :y', ['x' => $watchedCount, 'y' => number_format($title->episode_count)])
            : __('Episode :x', ['x' => $watchedCount]);
    }

    /**
     * The part of the anime the user watched in percent.
     *
     * @param Anime|Manga|Game|LiveAction $title
     *
     * @return float|null
     */
    public function progressPercentage(Anime|Manga|Game|LiveAction $title): ?float
    {
        if (!$title instanceof Anime || empty($title->episode_count)) {
            return null;
        }

        return min(100, round(($this->watchedCounts[$title->id] ?? 0) / $title->episode_count * 100, 1));
    }

    /**
     * The names of the library kinds the totals can show.
     *
     * @return array
     */
    public function trackingKinds(): array
    {
        $kinds = [
            UserLibraryKind::Anime => __('Anime'),
            UserLibraryKind::Manga => __('Manga'),
            UserLibraryKind::Game => __('Games'),
        ];
        $optionalKinds = [
            UserLibraryKind::LiveAction => __('Live Action'),
        ];

        return $kinds + array_filter($optionalKinds, fn (int $kind) => !empty($this->tracking[$kind]['statuses']), ARRAY_FILTER_USE_KEY);
    }

    /**
     * The figures of a library kind keyed by what they count.
     *
     * @param int $kind
     *
     * @return array
     */
    public function figures(int $kind): array
    {
        $totals = $this->tracking[$kind];
        $days = $totals['duration'] / 86400;

        return [
            __('Days') => number_format($days, $days > 0 && $days < 10 ? 1 : 0),
            match ($kind) {
                UserLibraryKind::Manga, UserLibraryKind::Novel => __('Chapters'),
                UserLibraryKind::Game => __('Games'),
                default => __('Episodes'),
            } => number_format($totals['count']),
            __('Mean Score') => $totals['meanScore'] === null ? __('N/A') : number_format($totals['meanScore'], 1),
        ];
    }
}
