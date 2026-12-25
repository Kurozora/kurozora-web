<?php

namespace App\Support\Journal;

use App\Enums\ChapterKind;
use App\Enums\ViewingSource;
use App\Models\Chapter;
use App\Models\Manga;
use App\Models\User;
use App\Models\UserReadChapter;
use App\Models\UserReadVolume;
use App\Models\Volume;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class JournalReading
{
    /**
     * The days the user read on, newest first.
     *
     * Each day holds one entry per manga, in the order the user last read them.
     *
     * @var array<int, array{key: string, date: CarbonImmutable, entries: array}>
     */
    public array $days = [];

    /**
     * Create the user's reading journal.
     *
     * @param User   $user
     * @param string $timezone
     */
    public function __construct(User $user, string $timezone)
    {
        ['reads' => $reads, 'lastChapterIDs' => $lastChapterIDs] = $this->rows($user);
        $daysByKey = [];

        foreach ($reads as $row) {
            $date = CarbonImmutable::parse($row['completed_at'], 'UTC')->setTimezone($timezone);
            $dayKey = $date->format('Y-m-d');
            $daysByKey[$dayKey] ??= ['key' => $dayKey, 'date' => $date->startOfDay(), 'entries' => []];
            $entry = &$daysByKey[$dayKey]['entries'][$row['manga_id']];

            // Rows come newest first, so the manga the user read last comes first.
            $entry ??= [
                'mangaID' => (int) $row['manga_id'],
                'chapters' => [],
                'volumes' => [],
                'chaptersRead' => 0,
                'isFinished' => false,
            ];

            if ($row['kind'] === 'volume') {
                $entry['volumes'][] = self::number($row['number']);
            } else {
                $entry['chaptersRead']++;
                $entry['chapters'][] = self::number($row['number']);
                $entry['isFinished'] = $entry['isFinished'] || ($lastChapterIDs[$row['manga_id']] ?? null) === (int) $row['item_id'];
            }

            unset($entry);
        }

        foreach ($daysByKey as $day) {
            $day['entries'] = array_map(function (array $entry) {
                $entry['chapters'] = array_values(array_unique(array_filter($entry['chapters'], fn ($number) => $number !== null)));
                $entry['volumes'] = array_values(array_unique(array_filter($entry['volumes'], fn ($number) => $number !== null)));
                sort($entry['chapters']);
                sort($entry['volumes']);

                return $entry;
            }, array_values($day['entries']));
            $this->days[] = $day;
        }
    }

    /**
     * Returns the reading journal of the signed-in user, built once per request.
     *
     * @return self
     */
    public static function current(): self
    {
        return once(fn () => new self(auth()->user(), request()->attributes->get('formatTimezone', 'UTC')));
    }

    /**
     * Returns the manga of the given entries, keyed by ID.
     *
     * @param array $entries
     *
     * @return Collection
     */
    public static function mangas(array $entries): Collection
    {
        return Manga::withoutGlobalScopes()
            ->with(['media', 'translation'])
            ->whereIn('id', array_unique(array_column($entries, 'mangaID')))
            ->get()
            ->keyBy('id');
    }

    /**
     * Returns a short description of what the user read of a manga on a day.
     *
     * @param array $entry
     *
     * @return string
     */
    public static function detail(array $entry): string
    {
        $parts = [];
        $chapters = $entry['chapters'];

        if (count($chapters) === 1) {
            $parts[] = __('Ch :x', ['x' => $chapters[0]]);
        } elseif (count($chapters) > 1) {
            $parts[] = __('Ch :x → :y', ['x' => $chapters[0], 'y' => end($chapters)]);
        }

        if ($entry['chaptersRead'] > 1) {
            $parts[] = trans_choice('{1} :x chapter|[2,*] :x chapters', $entry['chaptersRead'], ['x' => number_format($entry['chaptersRead'])]);
        }

        foreach ($entry['volumes'] as $volume) {
            $parts[] = __('Finished Vol :x', ['x' => $volume]);
        }

        return implode(' · ', $parts);
    }

    /**
     * Returns the user's finished chapter and volume reads with a known date, newest first, leaving out imports.
     *
     * Also returns the last regular chapter of each manga read, to tell when the user finished one.
     *
     * @param User $user
     *
     * @return array
     */
    protected function rows(User $user): array
    {
        $tvRating = request()->tvRating();

        // The state version changes with every read.
        return Cache::remember('journal-reading:' . $user->id . ':' . $user->state_version . ':' . $tvRating, now()->addHour(), function () use ($user, $tvRating) {
            $mangaTable = Manga::TABLE_NAME;
            $query = fn (string $readClass, string $itemClass, string $column, string $kind) => $readClass::completed()
                ->dated()
                ->toBase()
                ->join($itemClass::TABLE_NAME, $itemClass::TABLE_NAME . '.id', '=', $readClass::TABLE_NAME . '.' . $column)
                ->join($mangaTable, $mangaTable . '.id', '=', $itemClass::TABLE_NAME . '.manga_id')
                ->where($readClass::TABLE_NAME . '.user_id', '=', $user->id)
                ->where($readClass::TABLE_NAME . '.source', '!=', ViewingSource::Import)
                ->whereNull($itemClass::TABLE_NAME . '.deleted_at')
                ->whereNull($mangaTable . '.deleted_at')
                ->when($tvRating > 0, fn ($query) => $query->where($mangaTable . '.tv_rating_id', '<=', $tvRating))
                ->select([
                    $itemClass::TABLE_NAME . '.manga_id',
                    $itemClass::TABLE_NAME . '.id as item_id',
                    $itemClass::TABLE_NAME . '.number',
                    $readClass::TABLE_NAME . '.completed_at',
                    $readClass::TABLE_NAME . '.id as read_id',
                ])
                ->selectRaw('? as kind', [$kind])
                ->get()
                ->map(fn (object $row) => (array) $row);

            $reads = $query(UserReadChapter::class, Chapter::class, 'chapter_id', 'chapter')
                ->concat($query(UserReadVolume::class, Volume::class, 'volume_id', 'volume'))
                ->sortBy([['completed_at', 'desc'], ['read_id', 'desc']])
                ->values();

            $lastChapterIDs = Chapter::withoutGlobalScopes()
                ->whereIn('manga_id', $reads->pluck('manga_id')->unique())
                ->whereNull('deleted_at')
                ->where('kind', '=', ChapterKind::Regular)
                ->orderBy('sort_index')
                ->get(['id', 'manga_id'])
                ->groupBy('manga_id')
                ->map(fn (Collection $chapters) => (int) $chapters->last()->id)
                ->all();

            return ['reads' => $reads->all(), 'lastChapterIDs' => $lastChapterIDs];
        });
    }

    /**
     * Returns a stored chapter or volume number as a number without trailing zeros.
     *
     * @param mixed $number
     *
     * @return null|float
     */
    protected static function number(mixed $number): ?float
    {
        return $number === null ? null : (float) $number;
    }
}
