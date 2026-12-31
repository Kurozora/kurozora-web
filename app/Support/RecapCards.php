<?php

namespace App\Support;

use App\Console\Commands\Generators\GenerateRecaps;
use App\Enums\MediaCollection;
use App\Enums\RecapFigureKind;
use App\Enums\RecapStatType;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\Genre;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Media;
use App\Models\MediaStaff;
use App\Models\Person;
use App\Models\Recap;
use App\Models\RecapItem;
use App\Models\RecapStat;
use App\Models\Season;
use App\Models\Studio;
use App\Models\User;
use App\Models\UserWatchedEpisode;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class RecapCards
{
    /**
     * The number of ranked models cards choose from.
     *
     * @var int
     */
    const int MAXIMUM_MODELS = 25;

    /**
     * The number of frames on the card of the biggest binge.
     *
     * @var int
     */
    const int MAXIMUM_FRAMES = 30;

    /**
     * The largest share of people that still counts as being at the top.
     *
     * @var int
     */
    const int MAXIMUM_TOP_PERCENTILE = 50;

    /**
     * The types of titles keyed by their name in card keys.
     *
     * @var array
     */
    const array TITLE_TYPES = [
        'anime' => Anime::class,
        'manga' => Manga::class,
        'games' => Game::class,
        'live-action' => LiveAction::class,
    ];

    /**
     * The types of credits keyed by their name in card keys.
     *
     * @var array
     */
    const array CREDIT_TYPES = [
        'character' => Character::class,
        'voice' => Person::class,
        'creator' => MediaStaff::class,
        'studio' => Studio::class,
    ];

    /**
     * The colors of the medals on the card of milestones.
     *
     * @var array
     */
    const array MEDAL_COLORS = [['#FFB03A', '#E0483E'], ['#59E0C0', '#1D7FD1'], ['#D48BFF', '#5A3FD6']];

    /**
     * The user whose recap is shown.
     *
     * @var User
     */
    private User $user;

    /**
     * The year of the recap.
     *
     * @var int
     */
    private int $year;

    /**
     * The month of the recap, or zero for the whole year.
     *
     * @var int
     */
    private int $month;

    /**
     * The recaps of the period keyed by type.
     *
     * @var EloquentCollection|null
     */
    private ?EloquentCollection $recaps = null;

    /**
     * The stats of the period keyed by stat.
     *
     * @var EloquentCollection|null
     */
    private ?EloquentCollection $stats = null;

    /**
     * The highest ranked models keyed by type.
     *
     * @var Collection[]
     */
    private array $topModels = [];

    /**
     * Create a new instance.
     *
     * @param User $user
     * @param int  $year
     * @param int  $month
     */
    public function __construct(User $user, int $year, int $month)
    {
        $this->user = $user;
        $this->year = $year;
        $this->month = $month;
    }

    /**
     * The titles of the period's cards keyed by card.
     *
     * @return array
     */
    public function titles(): array
    {
        $titles = [];
        $tracked = array_filter(self::TITLE_TYPES, fn (string $type) => ($this->recaps()->get($type)?->total_series_count ?? 0) > 0);

        if ($tracked !== []) {
            $titles['overview'] = __('My :x', ['x' => $this->periodName()]);
        }

        foreach (array_keys($tracked) as $name) {
            $titles['top-' . $name] = $this->topTitle($name);
        }

        foreach ($tracked as $name => $type) {
            if ($this->recaps()->get($type)->total_series_count >= 6) {
                $titles['wall-' . $name] = $this->wallTitle($name);
            }
        }

        if ($this->month === 0) {
            foreach (array_keys($tracked) as $name) {
                $titles['months-' . $name] = $this->monthsTitle($name);
            }
        }

        if ($this->minutes()->sum() > 0) {
            $titles['time'] = __('Where My Time Went');
        }

        if ($this->stat(RecapStatType::TasteAge) !== null) {
            $titles['taste-age'] = __('My Taste Age');
        }

        if ($this->topRecap() !== null) {
            $titles['percentile'] = $this->percentileTitle();
        }

        if ($this->stat(RecapStatType::BusiestWeekday) !== null) {
            $titles['clock'] = __('When I Watch');
        }

        if (($this->stat(RecapStatType::BiggestBinge)?->value ?? 0) >= 3) {
            $titles['binge'] = __('Biggest Binge');
        }

        foreach (self::CREDIT_TYPES as $name => $type) {
            if (($this->recaps()->get($type)?->total_series_count ?? 0) > 0) {
                $titles[$name] = $this->creditTitle($name);
            }
        }

        $firstTitle = $this->stat(RecapStatType::FirstTitle);
        $lastTitle = $this->stat(RecapStatType::LastTitle);

        if ($firstTitle !== null && $lastTitle !== null && $firstTitle->model_id !== $lastTitle->model_id) {
            $titles['first-and-last'] = __('First and Last');
        }

        if (count($this->milestones()) >= 2) {
            $titles['milestones'] = __('Milestones');
        }

        return $titles;
    }

    /**
     * What the period's cards show.
     *
     * @param array|null $keys
     *
     * @return array[]
     */
    public function cards(?array $keys = null): array
    {
        $titles = $this->titles();
        $cards = [];

        if ($keys !== null) {
            $titles = array_intersect_key($titles, array_flip($keys));
        }

        foreach ($titles as $key => $title) {
            $card = $this->card($key);

            if ($card !== null) {
                $cards[] = $this->cardWith($key, $title, $card);
            }
        }

        return $cards;
    }

    /**
     * A card with the given content.
     *
     * @param string $key
     * @param string $title
     * @param array  $content
     *
     * @return array
     */
    public function cardWith(string $key, string $title, array $content): array
    {
        return [
            'key' => $key,
            'heading' => __('Re:CAP') . ' ' . $this->shortYear(),
            'title' => $title,
            'colors' => [],
            'imageURL' => null,
            'imageHeight' => null,
            'number' => null,
            'numberSize' => null,
            'caption' => null,
            'text' => [],
            'textSize' => null,
            'figure' => null,
            ...$content,
        ];
    }

    /**
     * The minutes and titles of the period in a few words.
     *
     * @return string
     */
    public function summary(): string
    {
        $minutes = $this->minutes()->sum();
        $count = fn (string $type) => $this->recaps()->get($type)?->total_series_count ?? 0;
        $name = collect(self::TITLE_TYPES)->search(fn (string $type) => $count($type) > 0);

        return implode(', ', array_filter([
            $minutes > 0 ? trans_choice(':x minute|:x minutes', $minutes, ['x' => number_format($minutes)]) : null,
            $name === false ? null : $this->titleCount($name, $count(self::TITLE_TYPES[$name])),
        ]));
    }

    /**
     * What the given card shows, or `null` when the period has no data for it.
     *
     * @param string $key
     *
     * @return array|null
     */
    private function card(string $key): ?array
    {
        [$kind, $name] = array_pad(explode('-', $key, 2), 2, null);

        return match (true) {
            $key === 'overview' => $this->overviewCard(),
            $kind === 'top' => $this->topCard($name),
            $kind === 'wall' => $this->wallCard($name),
            $kind === 'months' => $this->monthsCard($name),
            $key === 'time' => $this->timeCard(),
            $key === 'taste-age' => $this->tasteAgeCard(),
            $key === 'percentile' => $this->percentileCard(),
            $key === 'clock' => $this->clockCard(),
            $key === 'binge' => $this->bingeCard(),
            $key === 'first-and-last' => $this->firstAndLastCard(),
            $key === 'milestones' => $this->milestonesCard(),
            default => $this->creditCard($key),
        };
    }

    /**
     * Splits a localized sentence into words and the values it's about.
     *
     * @param string $sentence
     * @param array  $values
     *
     * @return array
     */
    private function runs(string $sentence, array $values): array
    {
        $runs = [];

        foreach (preg_split('/(:[a-z]+)/', $sentence, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $part) {
            $value = str_starts_with($part, ':') ? $values[substr($part, 1)] ?? null : null;

            if ($value === null) {
                $runs[] = self::run($part);
                continue;
            }

            if (is_array($value)) {
                if ($value['artwork']['url'] !== null) {
                    $runs[] = ['text' => null, 'isStrong' => false, 'artwork' => $value['artwork']];
                }

                $value = $value['text'];
            }

            $runs[] = self::run($value, true);
        }

        return $runs;
    }

    /**
     * A part of a sentence.
     *
     * @param string $text
     * @param bool   $isStrong
     *
     * @return array
     */
    private static function run(string $text, bool $isStrong = false): array
    {
        return ['text' => $text, 'isStrong' => $isStrong, 'artwork' => null];
    }

    /**
     * A figure and the items it's made of.
     *
     * @param int         $kind
     * @param iterable    $items
     * @param string|null $title
     * @param int|null    $count
     *
     * @return array
     */
    private static function figure(int $kind, iterable $items, ?string $title = null, ?int $count = null): array
    {
        return [
            'kind' => $kind,
            'title' => $title,
            'count' => $count,
            'items' => collect($items)
                ->map(fn (array $item) => ['title' => null, 'detail' => null, 'value' => null, 'artwork' => null, 'colors' => [], ...$item])
                ->values()
                ->all(),
        ];
    }

    // MARK: - Cards

    /**
     * The card with the whole period in a few sentences.
     *
     * @return array
     */
    private function overviewCard(): array
    {
        $names = array_keys(array_filter(self::TITLE_TYPES, fn (string $type) => ($this->recaps()->get($type)?->total_series_count ?? 0) > 0));
        $character = $this->topModels(Character::class)->first();
        $person = $this->topModels(Person::class)->first();
        $genre = $this->topModels(Genre::class)->first();

        $values = collect($names)->map(fn (string $name) => [
            'text' => $this->titleCount($name, $this->recaps()->get(self::TITLE_TYPES[$name])->total_series_count),
            'artwork' => $this->artwork($this->topModels(self::TITLE_TYPES[$name])->first()),
        ]);
        $minutes = $this->minutes()->sum();
        $values = [
            'minutes' => trans_choice(':x minute|:x minutes', $minutes, ['x' => number_format($minutes)]),
            ...collect(['first', 'second', 'third', 'fourth'])->take($values->count())->combine($values)->all(),
        ];

        $sentence = match (true) {
            $minutes === 0 => match (count($names)) {
                1 => __('I tracked :first.'),
                2 => __('I tracked :first and :second.'),
                3 => __('I tracked :first, :second and :third.'),
                default => __('I tracked :first, :second, :third and :fourth.'),
            },
            default => match (count($names)) {
                1 => __('I spent :minutes on :first.'),
                2 => __('I spent :minutes on :first and :second.'),
                3 => __('I spent :minutes on :first, :second and :third.'),
                default => __('I spent :minutes on :first, :second, :third and :fourth.'),
            },
        };
        $runs = $this->runs($sentence, $values);

        if ($character !== null) {
            $runs = [...$runs, self::run(' '), ...$this->runs(__(':character stole the show.'), ['character' => ['text' => $character->name, 'artwork' => $this->artwork($character)]])];
        }

        $sentence = match (true) {
            $person !== null && $genre !== null => $this->month === 0
                ? __('My voice of the year was :person, and I couldn’t get enough of :genre.')
                : __('My voice of the month was :person, and I couldn’t get enough of :genre.'),
            $person !== null => $this->month === 0 ? __('My voice of the year was :person.') : __('My voice of the month was :person.'),
            $genre !== null => __('I couldn’t get enough of :genre.'),
            default => null,
        };

        if ($sentence !== null) {
            $runs = [...$runs, self::run(' '), ...$this->runs($sentence, [
                'person' => ['text' => $person?->full_name, 'artwork' => $this->artwork($person)],
                'genre' => $genre?->name,
            ])];
        }

        return [
            'colors' => ['#5B6FC4', '#1B2047'],
            'text' => $runs,
            'textSize' => 27,
        ];
    }

    /**
     * The card of the period's top title.
     *
     * @param string $name
     *
     * @return array|null
     */
    private function topCard(string $name): ?array
    {
        $type = self::TITLE_TYPES[$name];
        $model = $this->topModels($type)->first();

        if ($model === null) {
            return null;
        }

        $banner = self::banner($model);
        $runs = $this->runs(__(':title came first out of :count.'), [
            'title' => ['text' => $model->title, 'artwork' => $this->artwork($model)],
            'count' => $this->titleCount($name, $this->recaps()->get($type)->total_series_count),
        ]);

        if ($model instanceof Anime && ($days = $this->daysToFinish($model)) !== null) {
            $runs = [...$runs, self::run(' '), ...$this->runs(__('I finished all :episodes in :days.'), [
                'episodes' => trans_choice(':count episode|:count episodes', $model->episode_count, ['count' => number_format($model->episode_count)]),
                'days' => trans_choice(':count day|:count days', $days, ['count' => number_format($days)]),
            ])];
        }

        return [
            'colors' => $this->colors($banner),
            'imageURL' => $banner?->getFullUrl(),
            'text' => $runs,
        ];
    }

    /**
     * The card with the posters of the period's titles.
     *
     * @param string $name
     *
     * @return array
     */
    private function wallCard(string $name): array
    {
        $type = self::TITLE_TYPES[$name];
        $count = $this->recaps()->get($type)->total_series_count;
        $artworks = $this->topModels($type)
            ->map(fn (Model $model) => ['artwork' => $this->artwork($model)])
            ->whereNotNull('artwork.url');

        return [
            'colors' => ['#17181D', '#0B0C0F'],
            'number' => number_format($count),
            'caption' => match ($name) {
                'manga' => __('manga in :x', ['x' => $this->periodName()]),
                'games' => trans_choice('game in :x|games in :x', $count, ['x' => $this->periodName()]),
                'live-action' => __('live action in :x', ['x' => $this->periodName()]),
                default => __('anime in :x', ['x' => $this->periodName()]),
            },
            'figure' => self::figure(RecapFigureKind::Wall, $artworks),
        ];
    }

    /**
     * The card with the top title of each month.
     *
     * @param string $name
     *
     * @return array|null
     */
    private function monthsCard(string $name): ?array
    {
        $recaps = $this->user->recaps()
            ->with(['recapItems' => fn ($query) => $query->where('position', '=', 1)->with($this->modelRelations())])
            ->where('type', '=', self::TITLE_TYPES[$name])
            ->where('year', '=', $this->year)
            ->whereBetween('month', [1, 12])
            ->orderBy('month')
            ->get()
            ->filter(fn (Recap $recap) => $recap->recapItems->first()?->model !== null)
            ->values();

        if ($recaps->isEmpty()) {
            return null;
        }

        $banner = self::banner($this->topModels(self::TITLE_TYPES[$name])->first() ?? $recaps->last()->recapItems->first()->model);
        $rowCount = $recaps->count();

        return [
            'colors' => $this->colors($banner),
            'imageURL' => $rowCount <= 9 ? $banner?->getFullUrl() : null,
            'imageHeight' => $rowCount <= 8 ? 0.25 : 0.18,
            'figure' => self::figure(RecapFigureKind::Months, $recaps->map(fn (Recap $recap) => [
                'title' => $recap->recapItems->first()->model->title,
                'detail' => CarbonImmutable::create($this->year, $recap->month)->locale(app()->getLocale())->shortMonthName,
                'artwork' => $this->artwork($recap->recapItems->first()->model),
            ])),
        ];
    }

    /**
     * The card that divides the period's time between kinds of titles.
     *
     * @return array
     */
    private function timeCard(): array
    {
        $minutes = $this->minutes()->filter()->sortDesc();
        $total = $minutes->sum();

        return [
            'colors' => ['#1D1F28', '#101116'],
            'number' => number_format($total),
            'numberSize' => 72,
            'caption' => trans_choice('minute|minutes', $total),
            'figure' => self::figure(RecapFigureKind::Blocks, $minutes->map(function (int $count, string $name) use ($total) {
                $model = $this->topModels(self::TITLE_TYPES[$name])->first();

                return [
                    'title' => $this->kindTitle($name),
                    'detail' => number_format($count),
                    'value' => $count / $total,
                    'artwork' => ['url' => $model === null ? null : self::banner($model)?->getFullUrl(), 'shape' => 'still'],
                ];
            })),
        ];
    }

    /**
     * The card of the period's taste age.
     *
     * @return array
     */
    private function tasteAgeCard(): array
    {
        $stat = $this->stat(RecapStatType::TasteAge);
        $startYear = $stat->occurred_at->year;
        $endYear = $startYear + GenerateRecaps::TASTE_AGE_ERA_LENGTH - 1;
        $title = $this->topModels(Anime::class)
            ->concat($this->topModels(Manga::class))
            ->first(function (Anime|Manga $model) use ($startYear, $endYear) {
                $year = $model->started_at?->year;

                return $year !== null && $year >= $startYear && $year <= $endYear;
            });

        return [
            'colors' => ['#E2783C', '#7A2A47'],
            'imageURL' => $title?->getFirstMedia(MediaCollection::Poster)?->getFullUrl(),
            'imageHeight' => 0.5,
            'number' => number_format($stat->value),
            'numberSize' => 150,
            'text' => $this->runs(__('I’m most into titles from :start to :end.'), ['start' => (string) $startYear, 'end' => (string) $endYear]),
        ];
    }

    /**
     * The card that places the user among everyone else.
     *
     * @return array
     */
    private function percentileCard(): array
    {
        $recap = $this->topRecap();
        $percent = rtrim(rtrim(number_format(100 - $recap->top_percentile, 1), '0'), '.') . '%';

        return [
            'colors' => ['#2A2210', '#0F0C06'],
            'text' => $this->runs(match ($recap->type) {
                Manga::class => __('I read more manga than :percent of Kurozora.'),
                Game::class => __('I played more games than :percent of Kurozora.'),
                LiveAction::class => __('I watched more live action than :percent of Kurozora.'),
                default => __('I watched more anime than :percent of Kurozora.'),
            }, ['percent' => $percent]),
            'figure' => self::figure(RecapFigureKind::Crowd, [[
                'value' => max(0, min(99, (int) floor($recap->top_percentile))),
                'artwork' => ['url' => $this->user->getFirstMedia(MediaCollection::Profile)?->smallestCopyUrl(), 'shape' => 'circle'],
            ]]),
        ];
    }

    /**
     * The card that draws the hours of the day as a clock.
     *
     * @return array
     */
    private function clockCard(): array
    {
        $hours = $this->watchedEpisodes()
            ->toBase()
            ->selectRaw('HOUR(' . UserWatchedEpisode::TABLE_NAME . '.completed_at) as hour, COUNT(*) as episodes_count')
            ->groupBy('hour')
            ->pluck('episodes_count', 'hour');
        $busiestHour = $this->stat(RecapStatType::BusiestHour)?->value ?? (int) $hours->sortDesc()->keys()->first();
        $hourName = localized_date(now()->startOfDay()->setHour($busiestHour), 'j');
        $weekday = now()->startOfWeek(CarbonInterface::MONDAY)->addDays($this->stat(RecapStatType::BusiestWeekday)->value - 1)->translatedFormat('l');

        return [
            'colors' => ['#E8934F', '#B24A78', '#241640'],
            'text' => $this->runs(__('Mostly on :weekday around :hour.'), ['weekday' => $weekday, 'hour' => $hourName]),
            'figure' => self::figure(RecapFigureKind::Clock, array_map(fn (int $hour) => ['value' => (int) ($hours[$hour] ?? 0)], range(0, 23)), $hourName),
        ];
    }

    /**
     * The card with a frame of each episode of the biggest binge.
     *
     * @return array
     */
    private function bingeCard(): array
    {
        $stat = $this->stat(RecapStatType::BiggestBinge);
        $frames = Episode::withoutGlobalScopes()
            ->with(['media'])
            ->whereIn('id', UserWatchedEpisode::where('user_id', '=', $this->user->id)
                ->whereBetween('completed_at', [$stat->occurred_at->startOfDay(), $stat->occurred_at->endOfDay()])
                ->select('episode_id'))
            ->orderBy('season_id')
            ->orderBy('number')
            ->limit(self::MAXIMUM_FRAMES)
            ->get()
            ->map(fn (Episode $episode) => $episode->getFirstMedia(MediaCollection::Banner)?->smallestCopyUrl())
            ->filter();

        return [
            'colors' => ['#2A1748', '#10091F'],
            'number' => number_format($stat->value),
            'caption' => trans_choice('episode in one day|episodes in one day', $stat->value),
            'figure' => $frames->isEmpty() ? null : self::figure(
                RecapFigureKind::Frames,
                $frames->map(fn (string $url) => ['artwork' => ['url' => $url, 'shape' => 'still']]),
                count: min(self::MAXIMUM_FRAMES, $stat->value)
            ),
        ];
    }

    /**
     * The card of the character, person or studio seen most.
     *
     * @param string $name
     *
     * @return array|null
     */
    private function creditCard(string $name): ?array
    {
        $model = $this->topModels(self::CREDIT_TYPES[$name])->first();

        if ($model === null) {
            return null;
        }

        $profile = $model->getFirstMedia(MediaCollection::Profile) ?? $model->getFirstMedia(MediaCollection::Logo);
        $url = $profile?->getFullUrl();
        $artwork = ['url' => $url, 'shape' => 'circle'];
        $value = [
            'text' => $model instanceof Person ? $model->full_name : $model->name,
            'artwork' => $artwork,
        ];
        $runs = match ($name) {
            'character' => $this->runs(__(':name stole the show.'), ['name' => $value]),
            'voice' => $this->runs(__('I heard :name in more anime than anyone else.'), ['name' => $value]),
            'creator' => $this->runs(__('No one worked on more of my titles than :name.'), ['name' => $value]),
            default => $this->runs(__('No studio made more of my anime than :name.'), ['name' => $value]),
        };

        // Logos stay whole in their circle.
        if ($model instanceof Studio) {
            return [
                'colors' => $this->colors($profile),
                'text' => $runs,
                'figure' => $url === null ? null : self::figure(RecapFigureKind::Portrait, [['artwork' => $artwork]]),
            ];
        }

        return [
            'colors' => $this->colors($profile),
            'imageURL' => $url,
            'text' => $runs,
            'textSize' => $url === null ? 34 : 22,
        ];
    }

    /**
     * The card of the first and last titles watched.
     *
     * @return array|null
     */
    private function firstAndLastCard(): ?array
    {
        $stats = collect([$this->stat(RecapStatType::FirstTitle), $this->stat(RecapStatType::LastTitle)]);

        if ($stats->contains(fn (RecapStat $stat) => $stat->model === null)) {
            return null;
        }

        return [
            'colors' => ['#B4566F', '#2A4B52'],
            'text' => $this->runs($this->month === 0 ? __('My year started with :first and ended with :last.') : __('My month started with :first and ended with :last.'), [
                'first' => $stats[0]->model->title,
                'last' => $stats[1]->model->title,
            ]),
            'figure' => self::figure(RecapFigureKind::Pair, $stats->map(fn (RecapStat $stat) => [
                'title' => $stat->model->title,
                'detail' => $stat->occurred_at === null ? null : localized_date($stat->occurred_at, 'MMMd'),
                'artwork' => $this->artwork($stat->model),
            ])),
        ];
    }

    /**
     * The card of what the user reached in the period.
     *
     * @return array
     */
    private function milestonesCard(): array
    {
        $ratings = $this->stat(RecapStatType::RatingsGiven)?->value ?? 0;
        $finished = $this->stat(RecapStatType::TitlesCompleted)?->value ?? 0;
        $achievements = $this->stat(RecapStatType::AchievementsEarned)?->value ?? 0;
        $runs = $ratings > 1 && $finished > 0 && $achievements > 1
            ? $this->runs(__('I rated :ratings titles, finished :finished and earned :achievements achievements.'), [
                'ratings' => number_format($ratings),
                'finished' => number_format($finished),
                'achievements' => number_format($achievements),
            ])
            : $this->runs(__('Here’s what :period added up to.'), ['period' => $this->periodName()]);

        return [
            'colors' => ['#0F6F74', '#062B3B'],
            'text' => $runs,
            'figure' => self::figure(RecapFigureKind::Medals, collect($this->milestones())->take(count(self::MEDAL_COLORS))->map(fn (array $milestone, int $index) => [
                ...$milestone,
                'colors' => self::MEDAL_COLORS[$index],
            ])),
        ];
    }

    // MARK: - Data

    /**
     * The recaps of the period keyed by type.
     *
     * @return EloquentCollection
     */
    private function recaps(): EloquentCollection
    {
        return $this->recaps ??= $this->user->recaps()
            ->where('year', '=', $this->year)
            ->where('month', '=', $this->month)
            ->get()
            ->keyBy('type');
    }

    /**
     * The stat of the period.
     *
     * @param int $stat
     *
     * @return RecapStat|null
     */
    private function stat(int $stat): ?RecapStat
    {
        $this->stats ??= RecapStat::with($this->modelRelations())
            ->where([
                ['user_id', '=', $this->user->id],
                ['year', '=', $this->year],
                ['month', '=', $this->month],
            ])
            ->get()
            ->keyBy(fn (RecapStat $recapStat) => $recapStat->stat->value);

        return $this->stats->get($stat);
    }

    /**
     * The highest ranked models of the given type.
     *
     * @param string $type
     *
     * @return Collection
     */
    private function topModels(string $type): Collection
    {
        return $this->topModels[$type] ??= $this->recaps()->get($type)?->recapItems()
            ->with($this->modelRelations())
            ->limit(self::MAXIMUM_MODELS)
            ->get()
            ->map(fn (RecapItem $recapItem) => $recapItem->model)
            ->filter()
            ->values() ?? collect();
    }

    /**
     * The relations cards read from ranked models.
     *
     * @return array
     */
    private function modelRelations(): array
    {
        $withTitleRelations = fn (Builder $query) => $query->with(['media', 'translation']);
        $withMedia = fn (Builder $query) => $query->with(['media']);

        return [
            'model' => fn ($morphTo) => $morphTo->constrain([
                Anime::class => $withTitleRelations,
                Manga::class => $withTitleRelations,
                Game::class => $withTitleRelations,
                LiveAction::class => $withTitleRelations,
                Character::class => $withTitleRelations,
                Person::class => $withMedia,
                Studio::class => $withMedia,
            ]),
        ];
    }

    /**
     * The minutes spent on each kind of title.
     *
     * @return Collection
     */
    private function minutes(): Collection
    {
        return collect(self::TITLE_TYPES)->map(fn (string $type) => (int) round(($this->recaps()->get($type)?->total_parts_duration ?? 0) / 60));
    }

    /**
     * The recap the user ranks highest in.
     *
     * @return Recap|null
     */
    private function topRecap(): ?Recap
    {
        return $this->recaps()
            ->whereIn('type', self::TITLE_TYPES)
            ->filter(fn (Recap $recap) => $recap->top_percentile > 0 && $recap->top_percentile <= self::MAXIMUM_TOP_PERCENTILE)
            ->sortBy('top_percentile')
            ->first();
    }

    /**
     * The numbers the user reached in the period.
     *
     * @return array
     */
    private function milestones(): array
    {
        return collect([
            RecapStatType::RatingsGiven => __('Ratings'),
            RecapStatType::TitlesCompleted => __('Finished'),
            RecapStatType::AchievementsEarned => __('Achievements'),
            RecapStatType::ReviewsWritten => __('Reviews'),
            RecapStatType::FavoritesAdded => __('Favorites'),
            RecapStatType::TitlesAdded => __('Titles Added'),
        ])
            ->map(fn (string $title, int $stat) => ['title' => $title, 'count' => $this->stat($stat)?->value ?? 0])
            ->filter(fn (array $milestone) => $milestone['count'] > 0)
            ->map(fn (array $milestone) => ['title' => $milestone['title'], 'detail' => number_format($milestone['count'])])
            ->values()
            ->all();
    }

    /**
     * The episodes the user finished in the period.
     *
     * @return Builder
     */
    private function watchedEpisodes(): Builder
    {
        $start = CarbonImmutable::create($this->year, max($this->month, 1));

        return UserWatchedEpisode::where(UserWatchedEpisode::TABLE_NAME . '.user_id', '=', $this->user->id)
            ->completed()
            ->dated()
            ->whereBetween(UserWatchedEpisode::TABLE_NAME . '.completed_at', [$start, $this->month === 0 ? $start->endOfYear() : $start->endOfMonth()]);
    }

    /**
     * The number of days between the first and last episode of an anime finished in the period.
     *
     * @param Anime $anime
     *
     * @return int|null
     */
    private function daysToFinish(Anime $anime): ?int
    {
        if ($anime->episode_count < 2) {
            return null;
        }

        $watched = $this->watchedEpisodes()
            ->join(Episode::TABLE_NAME, UserWatchedEpisode::TABLE_NAME . '.episode_id', '=', Episode::TABLE_NAME . '.id')
            ->join(Season::TABLE_NAME, Episode::TABLE_NAME . '.season_id', '=', Season::TABLE_NAME . '.id')
            ->where(Season::TABLE_NAME . '.anime_id', '=', $anime->id)
            ->toBase()
            ->selectRaw('COUNT(DISTINCT episode_id) as episodes_count, MIN(completed_at) as first_completed_at, MAX(completed_at) as last_completed_at')
            ->first();

        if ((int) $watched->episodes_count < $anime->episode_count) {
            return null;
        }

        return (int) CarbonImmutable::parse($watched->first_completed_at)->startOfDay()->diffInDays(CarbonImmutable::parse($watched->last_completed_at)->startOfDay()) + 1;
    }

    // MARK: - Artwork

    /**
     * The small artwork of a model in the shape of its kind.
     *
     * @param Model|null $model
     *
     * @return array
     */
    private function artwork(?Model $model): array
    {
        $isProfile = $model instanceof Character || $model instanceof Person;

        return [
            'url' => $model?->getFirstMedia($isProfile ? MediaCollection::Profile : MediaCollection::Poster)?->smallestCopyUrl(),
            'shape' => match (true) {
                $isProfile => 'circle',
                $model instanceof Manga => 'book',
                $model instanceof Game => 'square',
                $model instanceof LiveAction && ClientKinds::includesLiveAction() => 'film',
                default => 'poster',
            },
        ];
    }

    /**
     * The widest image of a title.
     *
     * @param Anime|Manga|Game|LiveAction $model
     *
     * @return Media|null
     */
    private static function banner(Anime|Manga|Game|LiveAction $model): ?Media
    {
        return $model->getFirstMedia(MediaCollection::Banner) ?? $model->getFirstMedia(MediaCollection::Poster);
    }

    /**
     * The background of a card that shows the given image.
     *
     * @param Media|null $media
     *
     * @return string[]
     */
    private function colors(?Media $media): array
    {
        $color = $media?->getCustomProperty('background_color');
        $channels = is_string($color) && preg_match('/^#?([0-9a-f]{6})/i', $color, $matches)
            ? array_map(hexdec(...), str_split($matches[1], 2))
            : [70, 80, 120];
        $luminance = (0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2]) / 255;
        $hex = fn (float $scale) => vsprintf('#%02X%02X%02X', array_map(fn (int $channel) => (int) min(255, round($channel * $scale + 8)), $channels));

        // White text stays readable on the lightest part.
        $scale = min(1, 0.24 / max($luminance, 0.01));

        return [$hex($scale), $hex($scale * 0.55)];
    }

    // MARK: - Names

    /**
     * The name of the period.
     *
     * @return string
     */
    public function periodName(): string
    {
        return $this->month === 0
            ? (string) $this->year
            : localized_date(CarbonImmutable::create($this->year, $this->month), 'yMMMM');
    }

    /**
     * The last two digits of the year.
     *
     * @return string
     */
    private function shortYear(): string
    {
        return __('’:x', ['x' => substr((string) $this->year, -2)]);
    }

    /**
     * The number of titles of a kind.
     *
     * @param string $name
     * @param int    $count
     *
     * @return string
     */
    private function titleCount(string $name, int $count): string
    {
        return match ($name) {
            'manga' => __(':x manga', ['x' => number_format($count)]),
            'games' => trans_choice(':x game|:x games', $count, ['x' => number_format($count)]),
            'live-action' => __(':x live action', ['x' => number_format($count)]),
            default => __(':x anime', ['x' => number_format($count)]),
        };
    }

    /**
     * The name of a kind of title.
     *
     * @param string $name
     *
     * @return string
     */
    private function kindTitle(string $name): string
    {
        return match ($name) {
            'manga' => __('Manga'),
            'games' => __('Games'),
            'live-action' => __('Live Action'),
            default => __('Anime'),
        };
    }

    /**
     * The title of a card about the top title of a kind.
     *
     * @param string $name
     *
     * @return string
     */
    private function topTitle(string $name): string
    {
        return match ($name) {
            'manga' => __('Top Manga'),
            'games' => __('Top Game'),
            'live-action' => __('Top Live Action'),
            default => __('Top Anime'),
        };
    }

    /**
     * The title of a poster wall.
     *
     * @param string $name
     *
     * @return string
     */
    private function wallTitle(string $name): string
    {
        return match ($name) {
            'manga' => __('My Manga'),
            'games' => __('My Games'),
            'live-action' => __('My Live Action'),
            default => __('My Anime'),
        };
    }

    /**
     * The title of a card with the top title of each month.
     *
     * @param string $name
     *
     * @return string
     */
    private function monthsTitle(string $name): string
    {
        return match ($name) {
            'manga' => __('Top Manga by Month'),
            'games' => __('Top Games by Month'),
            'live-action' => __('Top Live Action by Month'),
            default => __('Top Anime by Month'),
        };
    }

    /**
     * The title of the card that places the user among everyone else.
     *
     * @return string
     */
    private function percentileTitle(): string
    {
        return match ($this->topRecap()?->type) {
            Manga::class => __('Top Reader'),
            Game::class => __('Top Player'),
            default => __('Top Watcher'),
        };
    }

    /**
     * The title of a card about a character, person or studio.
     *
     * @param string $name
     *
     * @return string
     */
    private function creditTitle(string $name): string
    {
        $isYear = $this->month === 0;

        return match ($name) {
            'character' => $isYear ? __('Character of the Year') : __('Character of the Month'),
            'voice' => $isYear ? __('Voice of the Year') : __('Voice of the Month'),
            'creator' => $isYear ? __('Creator of the Year') : __('Creator of the Month'),
            default => $isYear ? __('Studio of the Year') : __('Studio of the Month'),
        };
    }
}
