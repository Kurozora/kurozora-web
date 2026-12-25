<?php

namespace App\Support\Journal;

use App\Enums\ViewingSource;
use App\Models\Anime;
use App\Models\Episode;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Illuminate\Database\Eloquent\Collection;

class JournalPresenter
{
    /**
     * The arrangement of the user's viewings.
     *
     * @var JournalArrangement $arrangement
     */
    public JournalArrangement $arrangement;

    /**
     * The shown anime by id.
     *
     * @var Collection $anime
     */
    protected Collection $anime;

    /**
     * The shown episodes by id.
     *
     * @var Collection $episodes
     */
    protected Collection $episodes;

    /**
     * Create a new presenter of the given entries.
     *
     * @param JournalArrangement $arrangement
     * @param JournalEntry[]     $entries
     * @param bool               $loadsEpisodes
     */
    public function __construct(JournalArrangement $arrangement, array $entries, bool $loadsEpisodes = true)
    {
        $this->arrangement = $arrangement;

        $animeIDs = array_values(array_unique(array_map(fn (JournalEntry $entry) => $entry->animeID, $entries)));
        $episodeIDs = $loadsEpisodes ? array_values(array_unique(array_merge(...array_map(fn (JournalEntry $entry) => array_map(fn (JournalViewing $viewing) => $viewing->episodeID, $entry->viewings), $entries)))) : [];

        $this->anime = Anime::withoutGlobalScopes()
            ->with(['media', 'translation'])
            ->whereIn('id', $animeIDs)
            ->get()
            ->keyBy('id');
        $this->episodes = empty($episodeIDs) ? new Collection : Episode::withoutGlobalScopes()
            ->with(['media', 'translation', 'anime.media'])
            ->whereIn('id', $episodeIDs)
            ->get()
            ->keyBy('id');
    }

    /**
     * Returns the anime of the given id.
     *
     * @param int $animeID
     *
     * @return Anime|null
     */
    public function anime(int $animeID): ?Anime
    {
        return $this->anime->get($animeID);
    }

    /**
     * Returns the episode of the given viewing.
     *
     * @param JournalViewing $viewing
     *
     * @return Episode|null
     */
    public function episode(JournalViewing $viewing): ?Episode
    {
        return $this->episodes->get($viewing->episodeID);
    }

    /**
     * Returns the user's rating of the given anime.
     *
     * @param int $animeID
     *
     * @return float|null
     */
    public function rating(int $animeID): ?float
    {
        $rating = $this->arrangement->ratings[$animeID]['rating'] ?? 0;

        return $rating > 0 ? $rating : null;
    }

    /**
     * Returns whether the user reviewed the given anime.
     *
     * @param int $animeID
     *
     * @return bool
     */
    public function hasReview(int $animeID): bool
    {
        return $this->arrangement->ratings[$animeID]['hasReview'] ?? false;
    }

    /**
     * Returns whether the user favorited the given anime.
     *
     * @param int $animeID
     *
     * @return bool
     */
    public function isFavorited(int $animeID): bool
    {
        return isset($this->arrangement->favoritedAnimeIDs[$animeID]);
    }

    /**
     * Returns the name of the given day.
     *
     * @param CarbonImmutable $date
     *
     * @return string
     */
    public static function dayTitle(CarbonImmutable $date): string
    {
        $today = CarbonImmutable::now($date->getTimezone())->startOfDay();
        $date = $date->locale(app()->getLocale());

        return match (true) {
            $date->equalTo($today) => __('Today'),
            $date->equalTo($today->subDay()) => __('Yesterday'),
            $date->year === $today->year => $date->isoFormat('dddd, MMMM D'),
            default => $date->isoFormat('dddd, MMMM D, YYYY'),
        };
    }

    /**
     * Returns the number of episodes and the watch time of the given viewings.
     *
     * @param JournalViewing[] $viewings
     *
     * @return string
     */
    public function summary(array $viewings): string
    {
        $parts = [$this->episodeCount(count($viewings))];
        $duration = $this->arrangement->duration($viewings);

        if ($duration >= 60) {
            $parts[] = CarbonInterval::seconds($duration)
                ->cascade()
                ->locale(app()->getLocale())
                ->forHumans(['short' => true, 'parts' => 2, 'minimumUnit' => 'minute']);
        }

        return implode(' · ', $parts);
    }

    /**
     * Returns the number of episodes as shown to the user.
     *
     * @param int $count
     *
     * @return string
     */
    public function episodeCount(int $count): string
    {
        return trans_choice('{1} :x episode|[2,*] :x episodes', $count, ['x' => number_format($count)]);
    }

    /**
     * Returns the episode count of the given entry.
     *
     * @param JournalEntry $entry
     *
     * @return string
     */
    public function entryDetail(JournalEntry $entry): string
    {
        return $entry->isBatch
            ? __('Marked :x episodes as watched', ['x' => number_format(count($entry->viewings))])
            : $this->episodeCount(count($entry->viewings));
    }

    /**
     * Returns the badges of the given entry.
     *
     * @param JournalEntry $entry
     *
     * @return string[]
     */
    public function badges(JournalEntry $entry): array
    {
        if (!$entry->isDated()) {
            return [];
        }

        return array_values(array_filter([
            $entry->isStarted ? __('Started') : null,
            $entry->isCompleted ? __('Completed') : null,
            $entry->isRewatch() ? __('Rewatch') : null,
        ]));
    }

    /**
     * Returns the season, number and title of the given viewing's episode.
     *
     * @param JournalViewing $viewing
     *
     * @return string
     */
    public function episodeTitle(JournalViewing $viewing): string
    {
        $numbers = $viewing->number !== $viewing->numberTotal
            ? __('S:x · E:y (E:z)', ['x' => $viewing->seasonNumber, 'y' => $viewing->number, 'z' => $viewing->numberTotal])
            : __('S:x · E:y', ['x' => $viewing->seasonNumber, 'y' => $viewing->number]);
        $title = $this->episode($viewing)?->title;

        return empty($title) ? $numbers : $numbers . ' · ' . $title;
    }

    /**
     * Returns the time of day of the given viewing.
     *
     * @param JournalViewing $viewing
     *
     * @return string
     */
    public function time(JournalViewing $viewing): string
    {
        return gmdate('g:i A', $viewing->localTimestamp);
    }

    /**
     * Returns the time, source, and order of the given viewing.
     *
     * @param JournalViewing $viewing
     * @param bool           $showsUnknownDate
     *
     * @return string
     */
    public function viewingDetail(JournalViewing $viewing, bool $showsUnknownDate = true): string
    {
        $details = [];

        if ($viewing->hasTime()) {
            $details[] = $this->time($viewing);
        } elseif (!$viewing->isDated() && $showsUnknownDate) {
            $details[] = __('Date unknown');
        }

        $details[] = match ($viewing->source) {
            ViewingSource::Manual => __('Marked on Kurozora'),
            ViewingSource::Scrobble => __('Scrobbled while streaming'),
            ViewingSource::Import => __('Imported'),
            default => null,
        };

        if ($viewing->isRewatch) {
            $details[] = __('Rewatch');
        }

        return implode(' · ', array_filter($details));
    }

    /**
     * Returns the CSS color of the lane color at the given index.
     *
     * @param int $colorIndex
     *
     * @return string
     */
    public static function laneColor(int $colorIndex): string
    {
        return 'var(--journal-lane-' . ($colorIndex % JournalArrangement::COLOR_COUNT) . ', var(--tint-color))';
    }
}
