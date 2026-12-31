<?php

namespace App\Support;

use App\Enums\LibraryCardNumber;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\MediaRating;
use App\Models\Season;
use App\Models\User;
use App\Models\UserFavorite;
use App\Models\UserLibrary;
use App\Models\UserWatchedEpisode;
use App\Scopes\MorphTvRatingScope;
use App\Services\ProfileShowcaseService;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Number;
use Illuminate\Validation\Rule;

class LibraryCard
{
    /**
     * The most titles a card shows.
     *
     * @var int
     */
    const int MAXIMUM_TITLES = 8;

    /**
     * The number of titles in front in Matte and Foil.
     *
     * @var int
     */
    const int LEADING_TITLES = 3;

    /**
     * The number of numbers on a card.
     *
     * @var int
     */
    const int NUMBER_COUNT = 3;

    /**
     * The user the library belongs to.
     *
     * @var User $user
     */
    public readonly User $user;

    /**
     * The kind of the library.
     *
     * @var int $kind
     */
    public readonly int $kind;

    /**
     * The only status on the card.
     *
     * @var int|null $status
     */
    public readonly ?int $status;

    /**
     * Whether the highest rated titles are on the card.
     *
     * @var bool $isAutomatic
     */
    public readonly bool $isAutomatic;

    /**
     * The titles on the card in order.
     *
     * @var Collection $titles
     */
    public readonly Collection $titles;

    /**
     * The number of titles in the library.
     *
     * @var int $total
     */
    public readonly int $total;

    /**
     * The values on the card keyed by number.
     *
     * @var array $values
     */
    public readonly array $values;

    /**
     * Whether the user picked the numbers.
     *
     * @var bool $hasPickedNumbers
     */
    public private(set) bool $hasPickedNumbers = false;

    /**
     * The number of titles in each status.
     *
     * @var array $statusCounts
     */
    private array $statusCounts = [];

    /**
     * Create a new instance.
     *
     * @param User     $user
     * @param int      $kind
     * @param int|null $status
     */
    private function __construct(User $user, int $kind, ?int $status)
    {
        $this->user = $user;
        $this->kind = $kind;
        $this->status = in_array($status, ProfileShowcaseService::STATUSES, true) ? $status : null;
    }

    // MARK: - Making

    /**
     * Returns the current card of a user's library.
     *
     * @param User       $user
     * @param int        $kind
     * @param array|null $choice The picked status, titles and numbers.
     *
     * @return LibraryCard
     */
    public static function make(User $user, int $kind, ?array $choice = null): LibraryCard
    {
        $choice ??= $user->settings?->library_cards[$kind] ?? [];
        $card = new self($user, $kind, $choice['status'] ?? null);
        $card->statusCounts = $card->countStatuses();
        $card->total = $card->status === null ? array_sum($card->statusCounts) : $card->statusCounts[$card->status] ?? 0;

        $titles = self::load($kind, $card->shareable($choice['titles'] ?? []));
        $card->isAutomatic = $titles->isEmpty();
        $card->titles = $card->isAutomatic
            ? self::load($kind, $card->highestRated())->take(self::MAXIMUM_TITLES)->values()
            : $titles;
        $card->hasPickedNumbers = !empty($choice['numbers']);
        $card->values = $card->measure($card->numbers($choice['numbers'] ?? []));

        return $card;
    }

    /**
     * Returns the card that was kept on a post.
     *
     * @param User       $user
     * @param array      $keptCard
     * @param Collection $titles
     *
     * @return LibraryCard
     */
    public static function kept(User $user, array $keptCard, Collection $titles): LibraryCard
    {
        $card = new self($user, $keptCard['kind'], $keptCard['status']);
        $card->total = $keptCard['total'];
        $card->isAutomatic = false;
        $card->titles = $titles;
        $card->values = array_column($keptCard['numbers'], 'value', 'number');

        return $card;
    }

    /**
     * Returns what a post keeps of the card.
     *
     * @return array
     */
    public function toKeep(): array
    {
        return [
            'kind' => $this->kind,
            'status' => $this->status,
            'total' => $this->total,
            'titles' => $this->titles->modelKeys(),
            'numbers' => array_map(fn (int $number) => ['number' => $number, 'value' => $this->values[$number]], array_keys($this->values)),
        ];
    }

    /**
     * Returns the given titles in order.
     *
     * @param int   $kind
     * @param int[] $titleIDs
     *
     * @return Collection
     */
    public static function load(int $kind, array $titleIDs): Collection
    {
        if ($titleIDs === []) {
            return new Collection();
        }

        $order = array_flip($titleIDs);

        return ProfileShowcaseService::TYPES[$kind]::withoutIgnoreList()
            ->with(['media', 'translation'])
            ->whereKey($titleIDs)
            ->get()
            ->sortBy(fn (Anime|Manga|Game|LiveAction $title) => $order[$title->id])
            ->values();
    }

    /**
     * Remembers what a user picked for their card.
     *
     * @param User       $user
     * @param int        $kind
     * @param array|null $choice
     *
     * @return void
     */
    public static function remember(User $user, int $kind, ?array $choice): void
    {
        $settings = $user->settings()->firstOrCreate();
        $choices = $settings->library_cards ?? [];
        unset($choices[$kind]);

        if ($choice !== null) {
            $choices[$kind] = $choice;
        }

        $settings->library_cards = $choices === [] ? null : $choices;
        $settings->save();

        $user->setRelation('settings', $settings);
    }

    // MARK: - Clients

    /**
     * Returns the validation rules of a choice.
     *
     * @param string $prefix
     *
     * @return array
     */
    public static function rules(string $prefix = ''): array
    {
        return [
            "{$prefix}status" => ['bail', 'nullable', 'integer', Rule::in(ProfileShowcaseService::STATUSES)],
            "{$prefix}titles" => ['bail', 'nullable', 'array', 'list', 'max:' . self::MAXIMUM_TITLES],
            "{$prefix}titles.*" => ['bail', 'integer', 'distinct', 'min:1'],
            "{$prefix}numbers" => ['bail', 'nullable', 'array', 'list', 'max:' . self::NUMBER_COUNT],
            "{$prefix}numbers.*" => ['bail', 'integer', 'distinct', new EnumValue(LibraryCardNumber::class, false)],
        ];
    }

    /**
     * Returns the choice in a request in the form it's kept.
     *
     * @param array $choice
     *
     * @return array
     */
    public static function choice(array $choice): array
    {
        return [
            'status' => isset($choice['status']) ? (int) $choice['status'] : null,
            'titles' => array_map(intval(...), $choice['titles'] ?? []),
            'numbers' => array_map(intval(...), $choice['numbers'] ?? []),
        ];
    }

    /**
     * Returns the kind and choice in the text of the website.
     *
     * @param string $text
     *
     * @return array|null
     */
    public static function parse(string $text): ?array
    {
        if (preg_match('/^(\d)(?:~(\d*)~([^~]*)~([\d.]*))?$/', $text, $parts) !== 1 || !UserLibraryKind::hasValue((int) $parts[1])) {
            return null;
        }

        $kind = (int) $parts[1];

        if (!isset($parts[4])) {
            return ['kind' => $kind, 'choice' => null];
        }

        $slugs = array_slice(array_values(array_filter(explode('.', $parts[3]))), 0, self::MAXIMUM_TITLES);
        $titleIDs = $slugs === [] ? collect() : ProfileShowcaseService::TYPES[$kind]::withoutIgnoreList()
            ->whereIn('slug', $slugs)
            ->pluck('id', 'slug');

        return [
            'kind' => $kind,
            'choice' => [
                'status' => $parts[2] === '' ? null : (int) $parts[2],
                'titles' => array_values(array_filter(array_map(fn (string $slug) => $titleIDs[$slug] ?? null, $slugs))),
                'numbers' => $parts[4] === '' ? [] : array_map(intval(...), explode('.', $parts[4])),
            ],
        ];
    }

    /**
     * Returns the card in the text of the website.
     *
     * @return string
     */
    public function text(): string
    {
        return $this->describe(true, true);
    }

    /**
     * Returns only what the user picked in the text of the website.
     *
     * @return string
     */
    public function choiceText(): string
    {
        return $this->describe(!$this->isAutomatic, $this->hasPickedNumbers);
    }

    /**
     * Returns the card with the given parts in the text of the website.
     *
     * @param bool $namesTitles
     * @param bool $namesNumbers
     *
     * @return string
     */
    private function describe(bool $namesTitles, bool $namesNumbers): string
    {
        return implode('~', [
            $this->kind,
            $this->status ?? '',
            $namesTitles ? $this->titles->pluck('slug')->implode('.') : '',
            $namesNumbers ? implode('.', array_keys($this->values)) : '',
        ]);
    }

    // MARK: - Text

    /**
     * Returns the name of the library.
     *
     * @return string
     */
    public function name(): string
    {
        if ($this->status === null) {
            return __(':x’s :y', ['x' => $this->user->username, 'y' => match ($this->kind) {
                UserLibraryKind::Manga => __('Manga Library'),
            UserLibraryKind::Novel => __('Novel Library'),
                UserLibraryKind::Game => __('Game Library'),
                UserLibraryKind::LiveAction => __('Live Action Library'),
                default => __('Anime Library'),
            }]);
        }

        $names = ['x' => $this->user->username, 'y' => __(UserLibraryStatus::getKindDescription($this->kind, $this->status))];

        return match ($this->kind) {
            UserLibraryKind::Manga => __(':x’s :y Manga', $names),
            UserLibraryKind::Novel => __(':x’s :y Novels', $names),
            UserLibraryKind::Game => __(':x’s :y Games', $names),
            UserLibraryKind::LiveAction => __(':x’s :y Live Action', $names),
            default => __(':x’s :y Anime', $names),
        };
    }

    /**
     * Returns the number of titles in words.
     *
     * @return string
     */
    public function detail(): string
    {
        $total = ['x' => Number::format($this->total, locale: icu_locale())];

        return match ($this->kind) {
            UserLibraryKind::Manga => __(':x manga', $total),
            UserLibraryKind::Novel => trans_choice(':x novel|:x novels', $this->total, $total),
            UserLibraryKind::Game => trans_choice(':x game|:x games', $this->total, $total),
            UserLibraryKind::LiveAction => __(':x live action', $total),
            default => __(':x anime', $total),
        };
    }

    /**
     * Returns the address of the library.
     *
     * @return string
     */
    public function url(): string
    {
        $parameters = ['user' => $this->user->slug];

        if ($this->status !== null) {
            $parameters['status'] = strtolower(UserLibraryStatus::getKindDescription($this->kind, $this->status));
        }

        return match ($this->kind) {
            UserLibraryKind::Manga => route('profile.manga.library', $parameters),
            UserLibraryKind::Novel => route('profile.novels.library', $parameters),
            UserLibraryKind::Game => route('profile.games.library', $parameters),
            UserLibraryKind::LiveAction => route('profile.live-action.library', $parameters),
            default => route('profile.anime.library', $parameters),
        };
    }

    /**
     * Returns the numbers with their labels.
     *
     * @return array
     */
    public function stats(): array
    {
        return array_map(fn (int $number) => [
            'value' => $this->format($number, $this->values[$number]),
            'label' => LibraryCardNumber::fromValue($number)->label($this->kind),
        ], array_keys($this->values));
    }

    /**
     * Returns the labels of the numbers the card can show.
     *
     * @return array
     */
    public function numberOptions(): array
    {
        return collect(LibraryCardNumber::available($this->kind, $this->status))
            ->mapWithKeys(fn (int $number) => [$number => LibraryCardNumber::fromValue($number)->label($this->kind)])
            ->all();
    }

    /**
     * Returns the names of the statuses with titles.
     *
     * @return array
     */
    public function statusOptions(): array
    {
        return collect(ProfileShowcaseService::STATUSES)
            ->filter(fn (int $status) => $status === $this->status || ($this->statusCounts[$status] ?? 0) > 0)
            ->mapWithKeys(fn (int $status) => [$status => __(UserLibraryStatus::getKindDescription($this->kind, $status))])
            ->all();
    }

    /**
     * Returns the text of a value.
     *
     * @param int        $number
     * @param float|null $value
     *
     * @return string
     */
    private function format(int $number, ?float $value): string
    {
        return match (true) {
            $value === null => __('N/A'),
            $number === LibraryCardNumber::MeanScore, $number === LibraryCardNumber::Days && $value > 0 && $value < 10 => Number::format($value, 1, locale: icu_locale()),
            default => Number::format(round($value), locale: icu_locale()),
        };
    }

    // MARK: - Library

    /**
     * The titles of the library other people can see.
     *
     * @param int|null $status
     *
     * @return HasMany
     */
    private function library(?int $status): HasMany
    {
        return UserLibraryKind::constrainMorph($this->user->library(), $this->kind, UserLibrary::TABLE_NAME . '.trackable_type', UserLibrary::TABLE_NAME . '.trackable_id')
            ->where(UserLibrary::TABLE_NAME . '.is_hidden', '=', false)
            ->whereIn(UserLibrary::TABLE_NAME . '.status', $status === null ? ProfileShowcaseService::STATUSES : [$status]);
    }

    /**
     * The number of titles in each status.
     *
     * @return array
     */
    private function countStatuses(): array
    {
        return $this->library(null)
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) as total_count')
            ->toBase()
            ->pluck('total_count', 'status')
            ->map(intval(...))
            ->all();
    }

    /**
     * The given titles that are in the library.
     *
     * @param int[] $titleIDs
     *
     * @return int[]
     */
    private function shareable(array $titleIDs): array
    {
        if ($titleIDs === []) {
            return [];
        }

        $trackedIDs = $this->library($this->status)
            ->whereIn('trackable_id', $titleIDs)
            ->pluck('trackable_id')
            ->all();

        return array_values(array_intersect($titleIDs, $trackedIDs));
    }

    /**
     * The titles the user rated highest.
     *
     * @return int[]
     */
    private function highestRated(): array
    {
        $library = UserLibrary::TABLE_NAME;
        $ratings = MediaRating::TABLE_NAME;

        return $this->library($this->status)
            ->leftJoin($ratings, function (JoinClause $join) use ($library, $ratings) {
                $join->on($ratings . '.model_id', '=', $library . '.trackable_id')
                    ->where($ratings . '.model_type', '=', ProfileShowcaseService::TYPES[$this->kind])
                    ->where($ratings . '.user_id', '=', $this->user->id);
            })
            ->orderByRaw('COALESCE(' . $ratings . '.rating, 0) DESC')
            ->orderBy($ratings . '.id', 'desc')
            ->orderByRaw($library . '.status = ? DESC', [UserLibraryStatus::Completed])
            ->orderBy($library . '.id', 'desc')
            // Some titles are restricted for the viewer.
            ->limit(self::MAXIMUM_TITLES * 2)
            ->pluck($library . '.trackable_id')
            ->all();
    }

    // MARK: - Numbers

    /**
     * The numbers on the card.
     *
     * @param int[] $pickedNumbers
     *
     * @return int[]
     */
    private function numbers(array $pickedNumbers): array
    {
        $available = LibraryCardNumber::available($this->kind, $this->status);
        $defaults = $this->status === null
            ? [
                LibraryCardNumber::Completed,
                LibraryCardNumber::InProgress,
                empty($this->statusCounts[UserLibraryStatus::Planning]) ? LibraryCardNumber::OnHold : LibraryCardNumber::Planning,
            ]
            : $available;

        return collect($pickedNumbers)
            ->intersect($available)
            ->concat($defaults)
            ->unique()
            ->take(self::NUMBER_COUNT)
            ->values()
            ->all();
    }

    /**
     * The values of the given numbers.
     *
     * @param int[] $numbers
     *
     * @return array
     */
    private function measure(array $numbers): array
    {
        $needsTime = array_intersect([LibraryCardNumber::Days, LibraryCardNumber::Progress], $numbers) !== [];
        $time = $needsTime ? $this->time() : null;

        return collect($numbers)
            ->mapWithKeys(fn (int $number) => [$number => match ($number) {
                LibraryCardNumber::Days => (float) $time->total_duration / 86400,
                LibraryCardNumber::Progress => (float) $time->total_count,
                LibraryCardNumber::MeanScore => $this->meanScore(),
                LibraryCardNumber::Favorites => (float) $this->favoriteCount(),
                default => (float) ($this->statusCounts[LibraryCardNumber::fromValue($number)->status()] ?? 0),
            }])
            ->all();
    }

    /**
     * The duration of the library and the number of its episodes or chapters.
     *
     * @return object
     */
    private function time(): object
    {
        if ($this->kind === UserLibraryKind::Anime) {
            return $this->visible(
                UserWatchedEpisode::completed()
                    ->where(UserWatchedEpisode::TABLE_NAME . '.user_id', '=', $this->user->id)
                    ->join(Episode::TABLE_NAME, Episode::TABLE_NAME . '.id', '=', UserWatchedEpisode::TABLE_NAME . '.episode_id')
                    ->join(Season::TABLE_NAME, Season::TABLE_NAME . '.id', '=', Episode::TABLE_NAME . '.season_id'),
                Season::TABLE_NAME . '.anime_id'
            )
                ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(' . Episode::TABLE_NAME . '.duration), 0) as total_duration')
                ->toBase()
                ->first();
        }

        $type = ProfileShowcaseService::TYPES[$this->kind];
        $titles = $type::TABLE_NAME;

        return $this->library($this->status ?? UserLibraryStatus::Completed)
            ->join($titles, $titles . '.id', '=', UserLibrary::TABLE_NAME . '.trackable_id')
            ->selectRaw(match ($this->kind) {
                UserLibraryKind::Manga, UserLibraryKind::Novel => "COALESCE(SUM($titles.chapter_count), 0) as total_count, COALESCE(SUM($titles.duration * $titles.page_count), 0) as total_duration",
                UserLibraryKind::LiveAction => "COALESCE(SUM($titles.episode_count), 0) as total_count, COALESCE(SUM($titles.duration * $titles.episode_count), 0) as total_duration",
                default => "COUNT(*) as total_count, COALESCE(SUM($titles.duration), 0) as total_duration",
            })
            ->toBase()
            ->first();
    }

    /**
     * The user's average rating.
     *
     * @return float|null
     */
    private function meanScore(): ?float
    {
        $average = $this->visible(
            UserLibraryKind::constrainMorph(MediaRating::withoutGlobalScope(MorphTvRatingScope::class), $this->kind, 'model_type', 'model_id')
                ->where('user_id', '=', $this->user->id)
                ->where('rating', '>', 0),
            MediaRating::TABLE_NAME . '.model_id'
        )
            ->avg('rating');

        return $average === null ? null : (float) $average;
    }

    /**
     * The number of the user's favorites.
     *
     * @return int
     */
    private function favoriteCount(): int
    {
        return $this->visible(
            UserLibraryKind::constrainMorph(UserFavorite::where('user_id', '=', $this->user->id), $this->kind, 'favorable_type', 'favorable_id'),
            UserFavorite::TABLE_NAME . '.favorable_id'
        )
            ->count();
    }

    /**
     * Limits a query to the titles the card covers.
     *
     * @param Builder $query
     * @param string  $titleColumn
     *
     * @return Builder
     */
    private function visible(Builder $query, string $titleColumn): Builder
    {
        $library = UserLibrary::TABLE_NAME;
        $entries = fn ($query) => $query->selectRaw('1')
            ->from($library)
            ->where($library . '.user_id', '=', $this->user->id)
            ->where($library . '.trackable_type', '=', ProfileShowcaseService::TYPES[$this->kind])
            ->whereColumn($library . '.trackable_id', '=', $titleColumn)
            ->whereNull($library . '.deleted_at');

        if ($this->status !== null) {
            return $query->whereExists(fn ($query) => $entries($query)
                ->where($library . '.status', '=', $this->status)
                ->where($library . '.is_hidden', '=', false));
        }

        return $query->whereNotExists(fn ($query) => $entries($query)
            ->where(fn ($query) => $query->where($library . '.is_hidden', '=', true)
                ->orWhere($library . '.status', '=', UserLibraryStatus::Ignored)));
    }
}
