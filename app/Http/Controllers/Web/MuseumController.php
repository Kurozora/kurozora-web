<?php

namespace App\Http\Controllers\Web;

use App\Enums\MediaCollection;
use App\Enums\UserLibraryKind;
use App\Http\Controllers\Controller;
use App\Models\KModel;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MuseumController extends Controller
{
    /**
     * Show the museum of the given kind.
     *
     * @param int $kind
     *
     * @return Application|Factory|View
     */
    public function index(int $kind): Application|Factory|View
    {
        $years = $this->years($kind);
        $counts = array_column($years, 'count');
        $yearNumbers = array_column($years, 'year');
        $isGame = $kind === UserLibraryKind::Game;

        return view('museum.index', [
            'slug' => $this->slug($kind),
            'kind' => $kind,
            'years' => $years,
            'currentYear' => $this->currentYear($yearNumbers),
            'itemHeight' => $isGame ? 112 : 160,
            'itemHeightRem' => $isGame ? '7rem' : '10rem',
            'skeletonClass' => $isGame ? 'h-28 w-28 rounded-3xl' : 'h-40 w-28 rounded-lg',
            'decades' => collect($years)->groupBy(fn ($year) => intdiv($year['year'], 10) * 10),
            'maxCount' => empty($counts) ? 1 : max($counts),
            'totalCount' => array_sum($counts),
            'startYear' => empty($yearNumbers) ? null : min($yearNumbers),
            'endYear' => empty($yearNumbers) ? null : max($yearNumbers),
            'canonicalUrl' => $this->canonicalUrl($kind),
            'ogDescription' => $this->ogDescription($kind),
        ]);
    }

    /**
     * Return the posters for every entry released in the given year.
     *
     * @param Request $request
     * @param int     $year
     *
     * @return JsonResponse
     */
    public function byYear(Request $request, int $year): JsonResponse
    {
        $kind = (int) $request->route('kind');
        $dateColumn = $this->dateColumn($kind);
        $user = auth()->user();

        $entries = UserLibraryKind::constrain($this->modelClass($kind)::withoutIgnoreList(), $kind)
            ->whereBetween($dateColumn, [$year . '-01-01', $year . '-12-31'])
            ->with([
                'translation',
                'media' => fn ($query) => $query->where('collection_name', '=', MediaCollection::Poster),
            ])
            ->when($user, fn ($query) => $query->with([
                'library' => fn ($library) => $library->where('user_id', '=', $user->id),
            ]))
            ->orderBy($dateColumn)
            ->orderBy('id')
            ->get();

        return response()->json(
            $entries->map(fn (KModel $entry) => [
                'item' => $kind . '.' . $entry->slug,
                'title' => $entry->title,
                'url' => $this->detailsUrl($kind, $entry),
                'poster' => $entry->getFirstMediaFullUrl(MediaCollection::Poster()) ?? asset('images/placeholders/anime_poster.webp'),
                'posterSrcset' => $entry->getFirstMedia(MediaCollection::Poster)?->srcset(),
                'backgroundColor' => $entry->getFirstMedia(MediaCollection::Poster)?->cssColor('background_color') ?? '#244630',
                'status' => $user ? $entry->library->first()?->status : null,
                'isHidden' => $user && $entry->library->first()?->is_hidden,
            ])
        );
    }

    /**
     * The release years of the given kind that hold entries paired with their counts.
     *
     * @param int $kind
     *
     * @return array
     */
    private function years(int $kind): array
    {
        $dateColumn = $this->dateColumn($kind);

        return UserLibraryKind::constrain($this->modelClass($kind)::withoutIgnoreList(), $kind)
            ->whereNotNull($dateColumn)
            ->selectRaw('YEAR(' . $dateColumn . ') as year, COUNT(*) as count')
            ->groupByRaw('YEAR(' . $dateColumn . ')')
            ->orderByRaw('YEAR(' . $dateColumn . ')')
            ->get()
            ->map(fn ($row) => [
                'year' => (int) $row->year,
                'count' => (int) $row->count,
            ])
            ->all();
    }

    /**
     * The year the museum opens on.
     *
     * @param array $availableYears
     *
     * @return int
     */
    private function currentYear(array $availableYears): int
    {
        $currentYear = now()->year;

        if (in_array($currentYear, $availableYears, true)) {
            return $currentYear;
        }

        $pastYears = array_filter($availableYears, fn ($year) => $year <= $currentYear);

        if (!empty($pastYears)) {
            return max($pastYears);
        }

        return empty($availableYears) ? $currentYear : min($availableYears);
    }

    /**
     * The model class backing the given kind.
     *
     * @param int $kind
     *
     * @return class-string
     */
    private function modelClass(int $kind): string
    {
        return UserLibraryKind::modelClass($kind);
    }

    /**
     * The release date column of the given kind.
     *
     * @param int $kind
     *
     * @return string
     */
    private function dateColumn(int $kind): string
    {
        return $kind === UserLibraryKind::Game ? 'published_at' : 'started_at';
    }

    /**
     * The URL slug of the given kind.
     *
     * @param int $kind
     *
     * @return string
     */
    private function slug(int $kind): string
    {
        return match ($kind) {
            UserLibraryKind::Manga => 'manga',
            UserLibraryKind::Novel => 'novels',
            UserLibraryKind::Game => 'games',
            UserLibraryKind::LiveAction => 'live-action',
            default => 'anime',
        };
    }

    /**
     * The canonical URL of the museum of the given kind.
     *
     * @param int $kind
     *
     * @return string
     */
    private function canonicalUrl(int $kind): string
    {
        return match ($kind) {
            UserLibraryKind::Manga => route('museum.manga'),
            UserLibraryKind::Novel => route('museum.novels'),
            UserLibraryKind::Game => route('museum.games'),
            UserLibraryKind::LiveAction => route('museum.live-action'),
            default => route('museum.anime'),
        };
    }

    /**
     * The OG description of the museum of the given kind.
     *
     * @param int $kind
     *
     * @return string
     */
    private function ogDescription(int $kind): string
    {
        return match ($kind) {
            UserLibraryKind::Manga => __('Walk through every manga year by year on :x, from the earliest releases to the newest. Explore the full timeline of anime, manga and games on the largest, free online database!', ['x' => config('app.name')]),
            UserLibraryKind::Novel => __('Walk through every novel year by year on :x, from the earliest releases to the newest. Explore the full timeline of anime, manga and games on the largest, free online database!', ['x' => config('app.name')]),
            UserLibraryKind::Game => __('Walk through every game year by year on :x, from the earliest releases to the newest. Explore the full timeline of anime, manga and games on the largest, free online database!', ['x' => config('app.name')]),
            UserLibraryKind::LiveAction => __('Walk through every live action title year by year on :x, from the earliest releases to the newest. Explore the full timeline of anime, manga and games on the largest, free online database!', ['x' => config('app.name')]),
            default => __('Walk through every anime year by year on :x, from the earliest releases to the newest. Explore the full timeline of anime, manga and games on the largest, free online database!', ['x' => config('app.name')]),
        };
    }

    /**
     * The web details URL for the given entry.
     *
     * @param int    $kind
     * @param KModel $entry
     *
     * @return string
     */
    private function detailsUrl(int $kind, KModel $entry): string
    {
        return match ($kind) {
            UserLibraryKind::Manga => route('manga.details', $entry->slug),
            UserLibraryKind::Novel => route('novels.details', $entry->slug),
            UserLibraryKind::Game => route('games.details', $entry->slug),
            UserLibraryKind::LiveAction => route('live-action.details', $entry->slug),
            default => route('anime.details', $entry->slug),
        };
    }
}
