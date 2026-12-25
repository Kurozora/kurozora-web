<?php

namespace App\Models;

use App\Enums\KTheme;
use App\Enums\LibraryCellStyle;
use App\Enums\LibraryEmbedAppearance;
use App\Enums\LibraryEmbedLayout;
use App\Enums\LibrarySortOption;
use App\Enums\LibrarySortType;
use App\Enums\ThemeSlot;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Scopes\MorphTvRatingScope;
use App\Traits\Model\HasPublicID;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

class LibraryEmbed extends KModel
{
    use HasPublicID;

    /**
     * The most titles an embed shows.
     *
     * @var int
     */
    const int MAXIMUM_TITLES = 24;

    /**
     * The most embeds a user can have.
     *
     * @var int
     */
    const int MAXIMUM_EMBEDS = 10;

    /**
     * The most websites an embed can be shown on.
     *
     * @var int
     */
    const int MAXIMUM_ALLOWED_ORIGINS = 10;

    /**
     * The most columns a grid image can have with any cell style.
     *
     * @var int
     */
    const int MAXIMUM_IMAGE_COLUMNS = 8;

    // Table name
    const string TABLE_NAME = 'library_embeds';
    protected $table = self::TABLE_NAME;

    /**
     * The model's default values for attributes.
     *
     * @var array
     */
    protected $attributes = [
        'appearance' => LibraryEmbedAppearance::Default,
        'kind' => UserLibraryKind::Anime,
        'status' => UserLibraryStatus::InProgress,
        'title_count' => self::MAXIMUM_TITLES,
        'allowed_origins' => '[]',
    ];

    /**
     * The themes already resolved for each appearance slot.
     *
     * @var array
     */
    protected array $resolvedThemes = [];

    /**
     * The "booted" method of the model.
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::saving(function (LibraryEmbed $libraryEmbed) {
            $imageColumnLimit = self::imageColumnLimit($libraryEmbed->cell_style ?? LibraryCellStyle::List);

            if ($libraryEmbed->image_column_count > $imageColumnLimit) {
                $libraryEmbed->image_column_count = $imageColumnLimit;
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'allowed_origins' => 'array',
            'kind' => 'integer',
            'status' => 'integer',
            'title_count' => 'integer',
            'sort_type' => 'integer',
            'sort_option' => 'integer',
            'layout' => 'integer',
            'cell_style' => 'integer',
            'image_column_count' => 'integer',
            'appearance' => 'integer',
            'has_transparent_background' => 'boolean',
            'has_automatic_height' => 'boolean',
            'shows_header' => 'boolean',
            'shows_progress' => 'boolean',
            'shows_rating' => 'boolean',
            'shows_full_titles' => 'boolean',
        ];
    }

    /**
     * The user whose library the embed shows.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The most columns a grid image can have with the given cell style.
     *
     * @param int $cellStyle
     *
     * @return int
     */
    public static function imageColumnLimit(int $cellStyle): int
    {
        return $cellStyle === LibraryCellStyle::Compact ? self::MAXIMUM_IMAGE_COLUMNS : 4;
    }

    /**
     * The number of columns a grid image has with the given cell style when its columns are automatic.
     *
     * @param int $cellStyle
     *
     * @return int
     */
    public static function automaticImageColumnCount(int $cellStyle): int
    {
        return $cellStyle === LibraryCellStyle::Compact ? 6 : 2;
    }

    /**
     * Retrieve the model for a bound value.
     *
     * @param mixed       $value
     * @param string|null $field
     *
     * @return Model|null
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        return $this->resolveRouteBindingQuery($this->newQuery(), $value, $field ?? $this->getRouteKeyName())->first();
    }

    /**
     * The titles the embed shows, in the embed's order.
     *
     * @return Collection
     */
    public function titles(): Collection
    {
        $query = UserLibraryKind::constrain($this->user->whereTracked($this->trackableClass()), $this->kind)
            ->withoutIgnoreList()
            ->with(['genres', 'media', 'mediaStat', 'themes', 'translation'])
            ->where(UserLibrary::TABLE_NAME . '.is_hidden', '=', false)
            ->wherePivot('status', '=', $this->status);

        return $this->sortTitles($query)
            ->orderBy(UserLibrary::TABLE_NAME . '.updated_at', 'desc')
            ->limit($this->title_count)
            ->get();
    }

    /**
     * The user's ratings of the given titles when the embed shows them.
     *
     * @param Collection $titles
     *
     * @return Collection
     */
    public function userRatings(Collection $titles): Collection
    {
        if (!$this->shows_rating || $titles->isEmpty()) {
            return collect();
        }

        return MediaRating::withoutGlobalScope(MorphTvRatingScope::class)
            ->where('user_id', '=', $this->user_id)
            ->where('model_type', '=', $this->trackableClass())
            ->whereIn('model_id', $titles->pluck('id'))
            ->pluck('rating', 'model_id');
    }

    /**
     * The number of episodes the user watched of the given titles when the embed shows progress.
     *
     * @param Collection $titles
     *
     * @return Collection|null
     */
    public function watchedEpisodeCounts(Collection $titles): ?Collection
    {
        if (!$this->shows_progress || $this->kind !== UserLibraryKind::Anime) {
            return null;
        }

        return $this->user->watchedEpisodeCounts($titles->pluck('id'));
    }

    /**
     * Orders the query by the embed's sort type and option.
     *
     * @param BelongsToMany $query
     *
     * @return BelongsToMany
     */
    protected function sortTitles(BelongsToMany $query): BelongsToMany
    {
        $trackableClass = $this->trackableClass();
        $trackableTable = $trackableClass::TABLE_NAME;
        $sortOption = $this->sort_option;

        return match ($this->sort_type) {
            LibrarySortType::Alphabetically => $query->orderBy($trackableTable . '.original_title', $sortOption === LibrarySortOption::Descending ? 'desc' : 'asc'),
            LibrarySortType::Popularity => $query->orderBy($trackableTable . '.rank_total', $sortOption === LibrarySortOption::Least ? 'desc' : 'asc'),
            LibrarySortType::Date => $query->orderBy(UserLibrary::TABLE_NAME . '.created_at', $sortOption === LibrarySortOption::Oldest ? 'asc' : 'desc'),
            LibrarySortType::Rating => $query->orderBy(
                MediaStat::select('rating_average')
                    ->whereColumn('model_id', $trackableTable . '.id')
                    ->where('model_type', '=', $trackableClass)
                    ->limit(1),
                $sortOption === LibrarySortOption::Worst ? 'asc' : 'desc'
            ),
            LibrarySortType::MyRating => $query->orderBy(
                MediaRating::withoutGlobalScope(MorphTvRatingScope::class)
                    ->select('rating')
                    ->whereColumn('model_id', $trackableTable . '.id')
                    ->where('model_type', '=', $trackableClass)
                    ->where('user_id', '=', $this->user_id)
                    ->limit(1),
                $sortOption === LibrarySortOption::Worst ? 'asc' : 'desc'
            ),
            default => $query,
        };
    }

    /**
     * The model class of the titles the embed shows.
     *
     * @return string
     */
    public function trackableClass(): string
    {
        return UserLibraryKind::modelClass($this->kind);
    }

    /**
     * The name of the library list the embed shows.
     *
     * @return string
     */
    public function statusDescription(): string
    {
        return match ($this->kind) {
            UserLibraryKind::Manga, UserLibraryKind::Novel => UserLibraryStatus::getMangaDescription($this->status),
            UserLibraryKind::Game => UserLibraryStatus::getGameDescription($this->status),
            default => UserLibraryStatus::getAnimeDescription($this->status),
        };
    }

    /**
     * The theme the embed uses for the given appearance slot.
     *
     * @param string $slot
     *
     * @return KTheme|AppTheme
     */
    public function theme(string $slot): KTheme|AppTheme
    {
        if ($this->appearance === LibraryEmbedAppearance::Default) {
            return KTheme::KUROZORA();
        }

        return $this->slotTheme($slot);
    }

    /**
     * The theme picked for the given appearance slot.
     *
     * @param string $slot
     *
     * @return KTheme|AppTheme
     */
    public function slotTheme(string $slot): KTheme|AppTheme
    {
        $slot = $slot === ThemeSlot::DARK ? ThemeSlot::DARK : ThemeSlot::LIGHT;
        $themeID = $slot === ThemeSlot::DARK ? $this->dark_theme : $this->light_theme;
        $cacheKey = $slot . ':' . $themeID;

        if (isset($this->resolvedThemes[$cacheKey])) {
            return $this->resolvedThemes[$cacheKey];
        }

        $defaultTheme = ThemeSlot::fromValue($slot)->defaultTheme();

        $theme = match (true) {
            $themeID === null => $defaultTheme,
            ctype_digit($themeID) => AppTheme::find($themeID) ?? $defaultTheme,
            KTheme::hasValue($themeID) => KTheme::fromValue($themeID),
            default => $defaultTheme,
        };

        return $this->resolvedThemes[$cacheKey] = $theme;
    }

    /**
     * The identifier an embed stores for the given default or premium theme.
     *
     * @param string $theme
     *
     * @return string|null
     */
    public static function themeIdentifierFrom(string $theme): ?string
    {
        if (ctype_digit($theme)) {
            return AppTheme::whereKey($theme)->exists() ? $theme : null;
        }

        $theme = strtolower($theme);
        $defaultThemes = array_map(fn (KTheme $kTheme) => $kTheme->value, KTheme::defaultCases());

        return in_array($theme, $defaultThemes, true) ? $theme : null;
    }

    /**
     * Whether the given theme identifier belongs to a premium theme.
     *
     * @param string $theme
     *
     * @return bool
     */
    public static function isPremiumTheme(string $theme): bool
    {
        return ctype_digit($theme);
    }

    /**
     * The identifier of the theme picked for the given appearance slot.
     *
     * @param string $slot
     *
     * @return string
     */
    public function themeIdentifier(string $slot): string
    {
        $theme = $this->slotTheme($slot);

        return $theme instanceof AppTheme ? (string) $theme->id : $theme->value;
    }

    /**
     * The name of the theme picked for the given appearance slot.
     *
     * @param string $slot
     *
     * @return string
     */
    public function themeName(string $slot): string
    {
        $theme = $this->slotTheme($slot);

        return $theme instanceof AppTheme ? $theme->name : $theme->stringValue();
    }

    /**
     * The preview colors of the theme picked for the given appearance slot.
     *
     * @param string $slot
     *
     * @return array
     */
    public function themePreviewColors(string $slot): array
    {
        $theme = $this->slotTheme($slot);

        if ($theme instanceof KTheme) {
            return $theme->previewColors();
        }

        return [
            'background' => $theme->global_background_color,
            'cell' => $theme->table_view_cell_background_color,
            'tint' => $theme->global_tint_color,
        ];
    }

    /**
     * The colors of the theme the embed uses for the given appearance slot.
     *
     * @param string $slot
     *
     * @return array
     */
    public function themeColors(string $slot): array
    {
        $theme = $this->theme($slot);

        if ($theme instanceof KTheme) {
            return $theme->colors();
        }

        return [
            'background' => $theme->global_background_color,
            'cell' => $theme->table_view_cell_background_color,
            'text' => $theme->global_text_color,
            'secondaryText' => $theme->global_sub_text_color,
            'tint' => $theme->global_tint_color,
        ];
    }

    /**
     * The name of the order the embed shows titles in.
     *
     * @return string
     */
    public function sortDescription(): string
    {
        if ($this->sort_type === LibrarySortType::None) {
            return __('Default');
        }

        return __(':x · :y', [
            'x' => __(LibrarySortType::getDescription($this->sort_type)),
            'y' => __(LibrarySortOption::getDescription($this->sort_option)),
        ]);
    }

    /**
     * The height the embed's code gives it.
     *
     * @return int
     */
    public function frameHeight(): int
    {
        if ($this->layout !== LibraryEmbedLayout::Row) {
            return 480;
        }

        $posterHeight = $this->kind === UserLibraryKind::Game ? 112 : 160;

        $cellHeight = match ($this->cell_style) {
            LibraryCellStyle::Detailed => 180,
            LibraryCellStyle::Compact => $posterHeight + 80,
            default => $posterHeight,
        };

        return 40 + $cellHeight + ($this->shows_header ? 40 : 0);
    }

    /**
     * The code that shows the embed on a website.
     *
     * @return string
     */
    public function embedCode(): string
    {
        return trim(view('components.embeds.library', [
            'url' => route('embed.library', $this),
            'title' => $this->libraryTitle(),
            'height' => $this->frameHeight(),
            'automaticHeight' => $this->has_automatic_height,
        ])->render());
    }

    /**
     * The URL of a title's page.
     *
     * @param Model $title
     *
     * @return string
     */
    public function titleUrl(Model $title): string
    {
        return match ($this->kind) {
            UserLibraryKind::Manga => route('manga.details', $title->slug),
            UserLibraryKind::Novel => route('novels.details', $title->slug),
            UserLibraryKind::Game => route('games.details', $title->slug),
            UserLibraryKind::LiveAction => route('live-action.details', $title->slug),
            default => route('anime.details', $title->slug),
        };
    }

    /**
     * The information line of a title.
     *
     * @param Model           $title
     * @param Collection|null $watchedEpisodeCounts
     *
     * @return string
     */
    public function information(Model $title, ?Collection $watchedEpisodeCounts): string
    {
        $information = [$title->mediaType?->name];

        if ($watchedEpisodeCounts !== null) {
            $watchedEpisodeCount = (int) $watchedEpisodeCounts->get($title->id, 0);
            $information[] = $title->episode_count
                ? __('Ep :x/:y', ['x' => $watchedEpisodeCount, 'y' => $title->episode_count])
                : __('Ep :x', ['x' => $watchedEpisodeCount]);
        }

        if ($this->showsReadingProgress()) {
            $information[] = $this->libraryEntry($title)?->progressLabel();
        }

        return implode(' · ', array_filter($information));
    }

    /**
     * Whether the embed shows how far the user read each manga.
     *
     * @return bool
     */
    public function showsReadingProgress(): bool
    {
        return $this->shows_progress && $this->kind === UserLibraryKind::Manga;
    }

    /**
     * The user's library entry for a title the embed lists.
     *
     * @param Model $title
     *
     * @return UserLibrary|null
     */
    public function libraryEntry(Model $title): ?UserLibrary
    {
        if ($title->pivot === null) {
            return null;
        }

        return (new UserLibrary)
            ->setRawAttributes($title->pivot->getAttributes(), true)
            ->setRelation('trackable', $title);
    }

    /**
     * The name of the embed in settings.
     *
     * @return string
     */
    public function name(): string
    {
        $kind = match ($this->kind) {
            UserLibraryKind::Manga => __('Manga'),
            UserLibraryKind::Novel => __('Novels'),
            UserLibraryKind::Game => __('Games'),
            UserLibraryKind::LiveAction => __('Live Action'),
            default => __('Anime'),
        };

        return __(':x · :y', ['x' => $kind, 'y' => __($this->statusDescription())]);
    }

    /**
     * The version of the embed's rendering options.
     *
     * @return string
     */
    public function previewVersion(): string
    {
        return substr(md5(json_encode($this->only([
            'kind', 'status', 'sort_type', 'sort_option', 'title_count', 'layout', 'cell_style', 'image_column_count', 'appearance',
            'light_theme', 'dark_theme', 'has_transparent_background', 'shows_header', 'shows_progress', 'shows_rating', 'shows_full_titles',
        ]))), 0, 8);
    }

    /**
     * The title of the library the embed shows.
     *
     * @return string
     */
    public function libraryTitle(): string
    {
        $username = $this->user->username;

        return match ($this->kind) {
            UserLibraryKind::Manga => __(':x’s :y', ['x' => $username, 'y' => __('Manga Library')]),
            UserLibraryKind::Novel => __(':x’s :y', ['x' => $username, 'y' => __('Novel Library')]),
            UserLibraryKind::Game => __(':x’s :y', ['x' => $username, 'y' => __('Game Library')]),
            UserLibraryKind::LiveAction => __(':x’s :y', ['x' => $username, 'y' => __('Live Action Library')]),
            default => __(':x’s :y', ['x' => $username, 'y' => __('Anime Library')]),
        };
    }

    /**
     * The URL of the library list on the user's profile.
     *
     * @return string
     */
    public function libraryUrl(): string
    {
        $parameters = [$this->user->slug, 'status' => strtolower($this->statusDescription())];

        return match ($this->kind) {
            UserLibraryKind::Manga => route('profile.manga.library', $parameters),
            UserLibraryKind::Novel => route('profile.novels.library', $parameters),
            UserLibraryKind::Game => route('profile.games.library', $parameters),
            UserLibraryKind::LiveAction => route('profile.live-action.library', $parameters),
            default => route('profile.anime.library', $parameters),
        };
    }

    /**
     * The `frame-ancestors` sources of the embed.
     *
     * @return string
     */
    public function frameAncestors(): string
    {
        return collect($this->allowed_origins)
            ->map(fn (string $origin) => self::originFrom($origin))
            ->filter()
            ->prepend("'self'")
            ->unique()
            ->join(' ');
    }

    /**
     * Whether the given origin is one of the embed's allowed websites.
     *
     * @param string $origin
     *
     * @return bool
     */
    public function allowsOrigin(string $origin): bool
    {
        $origin = self::originFrom($origin);

        return $origin !== null && collect($this->allowed_origins)
            ->map(fn (string $allowedOrigin) => self::originFrom($allowedOrigin))
            ->contains($origin);
    }

    /**
     * The origin of a website address.
     *
     * @param string $website
     *
     * @return string|null
     */
    public static function originFrom(string $website): ?string
    {
        $website = trim($website);

        if (!preg_match('/^[a-z][a-z0-9+.-]*:\/\//i', $website)) {
            $website = 'https://' . $website;
        }

        $components = parse_url($website);

        if ($components === false) {
            return null;
        }

        $scheme = strtolower($components['scheme'] ?? '');
        $host = strtolower($components['host'] ?? '');

        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        if (filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            return null;
        }

        if (!str_contains($host, '.') && $host !== 'localhost') {
            return null;
        }

        $port = isset($components['port']) ? ':' . $components['port'] : '';

        return $scheme . '://' . $host . $port;
    }
}
