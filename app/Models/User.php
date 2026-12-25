<?php

namespace App\Models;

use App\Enums\ContributorTier;
use App\Enums\PostReplyPermission;
use App\Enums\Language;
use App\Enums\MediaCollection;
use App\Enums\ReactionType;
use App\Enums\StaffActionKind;
use App\Enums\UserLibraryStatus;
use App\Enums\UserRole;
use App\Helpers\OptionsBag;
use App\Jobs\EvaluateAchievementsJob;
use App\Jobs\FetchSessionLocation;
use App\Jobs\PublishUserStateChange;
use App\Notifications\NewSession;
use App\Notifications\ResetPassword as ResetPasswordNotification;
use App\Notifications\VerifyEmail as VerifyEmailNotification;
use App\Observers\UserStateObserver;
use App\Parsers\MentionParser;
use App\Services\AchievementService;
use App\Support\GifDimensions;
use App\Support\GifProxyUrl;
use App\Support\OwnerAlert;
use App\Support\ProfileDecorations;
use App\Traits\HeartActionTrait;
use App\Traits\HelpfulnessActionTrait;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\Favoriter;
use App\Traits\Model\Followable;
use App\Traits\Model\Follower;
use App\Traits\Model\HasBlocking;
use App\Traits\Model\HasMuting;
use App\Traits\Model\HasSlug;
use App\Traits\Model\HasViews;
use App\Traits\Model\Impersonatable;
use App\Traits\Model\MediaRater;
use App\Traits\Model\Muteable;
use App\Traits\Model\Noter;
use App\Traits\Model\Reacts;
use App\Traits\Model\Reminder;
use App\Traits\Model\Tracker;
use App\Traits\Model\UserBlockable;
use App\Traits\SearchFilterable;
use App\Traits\Web\Auth\TwoFactorAuthenticatable;
use Browser;
use Carbon\Carbon;
use DB;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use IntlChar;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Scout\Searchable;
use Markdown;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Spatie\IcalendarGenerator\Components\Alert;
use Spatie\IcalendarGenerator\Components\Calendar;
use Spatie\IcalendarGenerator\Components\Event;
use Spatie\IcalendarGenerator\Properties\Parameter;
use Spatie\IcalendarGenerator\Properties\TextProperty;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sluggable\SlugOptions;
use Staudenmeir\EloquentJsonRelations\HasJsonRelationships;
use Throwable;
use URL;

class User extends Authenticatable implements HasLocalePreference, HasMedia, MustVerifyEmail, PasskeyUser, Sitemapable
{
    use Authorizable,
        Favoriter,
        Followable,
        Follower,
        HasApiTokens,
        HasBlocking,
        HasFactory,
        HasJsonRelationships,
        HasMuting,
        HasPushSubscriptions,
        HasSlug,
        HasUuids,
        HasViews,
        HeartActionTrait,
        HelpfulnessActionTrait,
        Impersonatable,
        InteractsWithMedia,
        InteractsWithMediaExtension,
        MediaRater,
        Muteable,
        Noter,
        Notifiable,
        PasskeyAuthenticatable,
        Prunable,
        Reacts,
        Reminder,
        Searchable,
        SearchFilterable,
        Tracker,
        TwoFactorAuthenticatable,
        UserBlockable;

    // Cache user's calendar
    const int|float CACHE_KEY_CALENDAR_SECONDS = 60 * 60 * 24;

    // Length limits
    const int MAX_BIOGRAPHY_LENGTH = 500;
    const int MINIMUM_SLUG_LENGTH = 3;
    const int MAXIMUM_SLUG_LENGTH = 30;
    const int MINIMUM_USERNAME_LENGTH = 1;
    const int MAXIMUM_USERNAME_LENGTH = 30;

    // Family limits
    const int MAX_CHILDREN = 6;

    // Staff roles
    const string STAFF_SECOND_FACTOR_REQUIRED_FROM = '2026-12-28';

    // Table name
    const string TABLE_NAME = 'users';
    protected $table = self::TABLE_NAME;

    // Guard only the role columns
    protected $guarded = [
        'role_flags',
        'roles_suspended_at',
    ];

    /**
     * Whether the user has a passkey.
     *
     * @var bool|null
     */
    protected ?bool $hasPasskeys = null;

    /**
     * Whether the user can reply in each checked conversation.
     *
     * @var array<int, bool>
     */
    protected array $conversationAccess = [];

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'anime_imported_at' => 'datetime',
            'manga_imported_at' => 'datetime',
            'subscribed_at' => 'datetime',
            'is_developer' => 'bool',
            'is_early_supporter' => 'bool',
            'is_staff' => 'bool',
            'role_flags' => UserRole::class,
            'roles_suspended_at' => 'datetime',
            'contributor_tier' => ContributorTier::class,
            'is_contributor' => 'bool',
            'is_pro' => 'bool',
            'is_subscribed' => 'bool',
            'is_verified' => 'bool',
            'can_change_username' => 'bool',
        ];
    }

    /**
     * Bootstrap the model and its traits.
     *
     * @return void
     */
    protected static function boot(): void
    {
        parent::boot();

        static::created(function (User $user) {
            $user->settings()->create();

            DB::afterCommit(function () use ($user) {
                app(AchievementService::class)->evaluate($user);
            });
        });

        static::saving(function (User $user) {
            // Strip HTML tags
            if (empty($user->biography)) {
                $user->biography = null;
                $user->biography_markdown = null;
                $user->biography_html = null;
            } else {
                $user->biography = strip_tags(trim(Markdown::parse(nl2br($user->biography))));

                // Parse user mentions
                $parser = new MentionParser($user, [
                    'notify' => false,
                ]);
                $user->biography_markdown = $parser->parse($user->biography);

                // Parse user mentions
                $user->biography_html = trim(Markdown::parse(nl2br($user->biography_markdown)));
            }
        });
    }

    /**
     * Get the columns that should receive a unique identifier.
     *
     * @return array
     */
    public function uniqueIds(): array
    {
        return [
            'uuid',
        ];
    }

    /**
     * The broadcast channel name the user receives notifications on.
     */
    public function receivesBroadcastNotificationsOn(): string
    {
        return 'users.' . $this->getKey();
    }

    /**
     * Registers the media collections for the model.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::Profile)
            ->singleFile()
            ->useFallbackUrl('https://ui-avatars.com/api/?name=' . $this->username . '&color=FFFFFF&background=AAAAAA&length=1&bold=true&size=256');
        $this->addMediaCollection(MediaCollection::Banner)
            ->singleFile();
    }

    /**
     * Get the options for generating the slug.
     *
     * @return SlugOptions
     */
    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom(fn (self $user): string => $user->slugSourceFromUsername())
            ->skipGenerateWhen(function () {
//                dd(!isset($this->slug), !isset($this->can_change_username));
//                if (!isset($this->slug) || !isset($this->can_change_username)) {
//                    return true;
//                }

                return !(empty($this->slug) || $this->can_change_username);
            })
            ->usingSeparator('_')
            ->slugsShouldBeNoLongerThan(self::MAXIMUM_SLUG_LENGTH)
            ->saveSlugsTo('slug');
    }

    /**
     * Get the slug source derived from the username.
     *
     * @return string
     */
    public function slugSourceFromUsername(): string
    {
        $source = $this->romanize((string) $this->username);
        $slug = Str::slug($this->nameSymbols($source), '_');

        if ($slug === '' || mb_strlen($slug) < self::MINIMUM_SLUG_LENGTH) {
            return self::defaultUsername();
        }

        return $this->limitSlugToWords($slug, self::MAXIMUM_SLUG_LENGTH);
    }

    /**
     * Romanize text to ASCII.
     *
     * @param string $value
     * @return string
     */
    protected function romanize(string $value): string
    {
        $latin = transliterator_transliterate('Any-Latin', $value) ?: $value;

        // Seat silent glottals as vowels.
        $latin = strtr($latin, [
            "\u{02BC}" => 'e', // aleph, hamza
            "\u{02BE}" => 'e', // hamza
            "\u{02BF}" => 'a', // ayin
        ]);

        return transliterator_transliterate('Latin-ASCII', $latin) ?: $latin;
    }

    /**
     * Replace emoji and symbol characters with their Unicode names.
     *
     * @param string $value
     * @return string
     */
    protected function nameSymbols(string $value): string
    {
        $characters = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $source = '';
        $previous = null;

        foreach ($characters as $character) {
            $isSymbol = in_array(IntlChar::charType($character), [
                IntlChar::CHAR_CATEGORY_CURRENCY_SYMBOL,
                IntlChar::CHAR_CATEGORY_OTHER_SYMBOL,
            ], true);

            if (!$isSymbol) {
                $source .= $character;
                $previous = null;
                continue;
            }

            // Collapse repeated emoji.
            if ($character !== $previous) {
                $source .= ' ' . (IntlChar::charName($character) ?? '') . ' ';
                $previous = $character;
            }
        }

        return $source;
    }

    /**
     * Trim a slug to the given length without splitting a word.
     *
     * @param string $slug
     * @param int $limit
     * @return string
     */
    protected function limitSlugToWords(string $slug, int $limit): string
    {
        if (strlen($slug) <= $limit) {
            return $slug;
        }

        $trimmed = '';

        foreach (explode('_', $slug) as $word) {
            $candidate = $trimmed === '' ? $word : $trimmed . '_' . $word;

            if (strlen($candidate) > $limit) {
                break;
            }

            $trimmed = $candidate;
        }

        return $trimmed !== '' ? $trimmed : substr($slug, 0, $limit);
    }

    /**
     * Generate a default username.
     *
     * @return string
     */
    public static function defaultUsername(): string
    {
        return str()->random(8);
    }

    /**
     * The orderable properties.
     *
     * @return array[]
     */
    public static function webSearchOrders(): array
    {
        $order = [
            'username' => [
                'title' => __('Name'),
                'options' => [
                    'Default' => null,
                    'A-Z' => 'asc',
                    'Z-A' => 'desc',
                ],
                'selected' => null,
            ],
            'created_at' => [
                'title' => __('Join Date'),
                'options' => [
                    'Default' => null,
                    'Newest' => 'desc',
                    'Oldest' => 'asc',
                ],
                'selected' => null,
            ],
        ];

        return $order;
    }

    /**
     * The filterable properties.
     *
     * @return array[]
     */
    public static function webSearchFilters(): array
    {
        return [];
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        $createdAt = is_string($this->created_at) ? Carbon::parse($this->created_at) : $this->created_at;
        $updatedAt = is_string($this->updated_at) ? Carbon::parse($this->updated_at) : $this->updated_at;

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'letter' => str_index($this->username),
            'username' => $this->username,
            'biography' => $this->biography,
            'is_pro' => $this->is_pro,
            'is_subscribed' => $this->is_subscribed,
            'created_at' => $createdAt?->timestamp,
            'updated_at' => $updatedAt?->timestamp,
        ];
    }

    /**
     * Get the prunable model query.
     *
     * @return Builder
     */
    public function prunable(): Builder
    {
        return static::where([
            ['siwa_id', '=', null],
            ['email_verified_at', '=', null],
            ['is_pro', '=', false],
            ['is_subscribed', '=', false],
            ['created_at', '<', now()->subDays(30)],
        ])
            ->whereDoesntHave('library');
    }

    /**
     * Determine if the user can impersonate another user.
     *
     * @return bool
     */
    public function canImpersonate(): bool
    {
        return $this->isSuperAdmin();
    }

    /**
     * Determine if the user can be impersonated.
     *
     * @return bool
     */
    public function canBeImpersonated(): bool
    {
        return !$this->isSuperAdmin();
    }

    /**
     * Determine whether the user holds the given role.
     *
     * @param UserRole|int $role
     *
     * @return bool
     */
    public function hasUserRole(UserRole|int $role): bool
    {
        return ($this->role_flags?->hasFlag($role) ?? false) && $this->rolesAreInEffect();
    }

    /**
     * Determine whether the user holds any role.
     *
     * @return bool
     */
    public function hasAnyUserRole(): bool
    {
        return $this->holdsUserRoles() && $this->rolesAreInEffect();
    }

    /**
     * Determine whether the account has been given any role.
     *
     * @return bool
     */
    public function holdsUserRoles(): bool
    {
        return ($this->role_flags?->value ?? UserRole::None) !== UserRole::None;
    }

    /**
     * Determine whether the account has the second factor staff roles require.
     *
     * @return bool
     */
    public function hasStaffSecondFactor(): bool
    {
        return $this->hasEnabledTwoFactorAuthentication() || $this->hasPasskeysEnabled();
    }

    /**
     * Set the roles the owner can grant and record what changed.
     *
     * @param int  $roleFlags
     * @param User $changedBy
     *
     * @return void
     */
    public function changeRoles(int $roleFlags, User $changedBy): void
    {
        $grantableRoleFlags = UserRole::Moderator | UserRole::Editor | UserRole::Admin;

        DB::transaction(function () use ($roleFlags, $changedBy, $grantableRoleFlags) {
            $previousRoleFlags = $this->role_flags?->value ?? UserRole::None;

            $this->forceFill([
                'role_flags' => ($previousRoleFlags & ~$grantableRoleFlags) | ($roleFlags & $grantableRoleFlags),
            ])->save();

            StaffAction::recordRoleChanges($this, $previousRoleFlags, $changedBy);
        });
    }

    /**
     * Suspend the user's roles until the owner reinstates them.
     *
     * @param array $details
     *
     * @return void
     */
    public function suspendRoles(array $details = []): void
    {
        DB::transaction(function () use ($details) {
            $this->forceFill(['roles_suspended_at' => now()])->saveQuietly();

            StaffAction::record(StaffActionKind::SuspendRoles, $this, null, $details);
        });

        OwnerAlert::send('Staff roles suspended.', [
            'user' => $this->username . ' (ID: ' . $this->id . ')',
            'details' => $details,
        ]);
    }

    /**
     * Reinstate the user's suspended roles.
     *
     * @param User $reinstatedBy
     *
     * @return void
     */
    public function reinstateRoles(User $reinstatedBy): void
    {
        DB::transaction(function () use ($reinstatedBy) {
            $this->forceFill(['roles_suspended_at' => null])->saveQuietly();

            StaffAction::record(StaffActionKind::ReinstateRoles, $this, $reinstatedBy);
        });

        OwnerAlert::send('Staff roles reinstated.', [
            'user' => $this->username . ' (ID: ' . $this->id . ')',
            'reinstated_by' => $reinstatedBy->username . ' (ID: ' . $reinstatedBy->id . ')',
        ]);
    }

    /**
     * Determine whether the user's roles are in effect.
     *
     * @return bool
     */
    private function rolesAreInEffect(): bool
    {
        if ($this->roles_suspended_at !== null) {
            return false;
        }

        if (now()->lt(self::STAFF_SECOND_FACTOR_REQUIRED_FROM) || $this->hasEnabledTwoFactorAuthentication()) {
            return true;
        }

        return $this->hasPasskeys ??= $this->hasPasskeysEnabled();
    }

    /**
     * Determine whether the user is the owner.
     *
     * @return bool
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasUserRole(UserRole::SuperAdmin);
    }

    public function getNameAttribute(): string
    {
        return $this->username;
    }

    /**
     * Returns a child account's parent account.
     *
     * @return BelongsTo
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    /**
     * Returns user's child accounts.
     *
     * @return HasMany
     */
    public function children(): HasMany
    {
        return $this->hasMany(User::class, 'parent_id');
    }

    /**
     * Returns the language the user has.
     *
     * @return Attribute
     */
    protected function language(): Attribute
    {
        return Attribute::get(fn () => Language::fromCode($this->language_id));
    }

    /**
     * The user's preferred locale for notifications and localization.
     *
     * @return null|string
     */
    public function preferredLocale(): ?string
    {
        return $this->language_id;
    }

    /**
     * Returns the associated posts for the user.
     *
     * @return HasMany
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Toggle the pinned state of a post.
     *
     * @param Post $post
     *
     * @return bool
     * @throws Throwable
     */
    public function togglePin(Post $post): bool
    {
        // Database transaction for atomicity
        return DB::transaction(function () use ($post) {
            // Unpin if the same post already pinned
            if ($post->is_pinned) {
                $post->updateQuietly([
                    'is_pinned' => false,
                ]);
                return false;
            }

            // Unpin any currently pinned post
            $this->posts()
                ->where('is_pinned', true)
                ->update([
                    'is_pinned' => false,
                ]);

            // Pin the new post
            // Saving with events would parse the content again and notify everyone it mentions.
            $post->updateQuietly([
                'is_pinned' => true,
            ]);

            return true;
        });
    }

    /**
     * Add a post to the user's highlights or remove it from them.
     *
     * @param Post $post
     *
     * @return bool
     */
    public function toggleHighlight(Post $post): bool
    {
        // Saving with events would parse the content again and notify everyone it mentions.
        $post->updateQuietly([
            'highlighted_at' => $post->highlighted_at === null ? now() : null,
        ]);

        return $post->highlighted_at !== null;
    }

    /**
     * Whether the user has highlights the given user can see.
     *
     * @param User|null $viewer
     *
     * @return bool
     */
    public function hasHighlightsFor(?User $viewer): bool
    {
        // The column might not exist yet while a deploy is in progress.
        return rescue(fn () => $this->posts()
            ->highlighted()
            ->withinAudienceOf($viewer)
            ->exists(), false, false);
    }

    /**
     * Returns the associated sessions for the user
     *
     * @return HasMany
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }

    /**
     * Returns the most recently used personal access token for the user.
     *
     * @return MorphOne
     */
    public function latestToken(): MorphOne
    {
        return $this->morphOne(PersonalAccessToken::class, 'tokenable')
            ->ofMany('last_used_at', 'max');
    }

    /**
     * Returns the most recently active session for the user.
     *
     * @return HasOne
     */
    public function latestSession(): HasOne
    {
        return $this->hasOne(Session::class)
            ->ofMany('last_activity', 'max');
    }

    /**
     * The user's settings.
     *
     * @return HasOne
     */
    public function settings(): HasOne
    {
        return $this->hasOne(UserSetting::class);
    }

    /**
     * Whether the user is asked to read the posts about an episode after watching it.
     *
     * @return bool
     */
    public function seesEpisodePostsPrompt(): bool
    {
        return $this->settings()->first()?->episode_posts_prompt_enabled ?? true;
    }

    /**
     * Whether a title is marked as completed once its last episode is tracked.
     *
     * @return bool
     */
    public function completesTitles(): bool
    {
        return $this->settings()->first()?->completes_titles ?? true;
    }

    /**
     * The user's personal custom themes.
     *
     * @return HasMany
     */
    public function customAppThemes(): HasMany
    {
        return $this->hasMany(UserAppTheme::class)
            ->latest();
    }

    /**
     * The user's connected Discord account.
     *
     * @return HasOne
     */
    public function discordConnection(): HasOne
    {
        return $this->hasOne(DiscordConnection::class);
    }

    /**
     * The user's connected Patreon account.
     *
     * @return HasOne
     */
    public function patreonConnection(): HasOne
    {
        return $this->hasOne(PatreonConnection::class);
    }

    /**
     * The lists from the user's library that the user embeds on other websites.
     *
     * @return HasMany
     */
    public function libraryEmbeds(): HasMany
    {
        return $this->hasMany(LibraryEmbed::class)
            ->chaperone();
    }

    /**
     * Increments the user's state version.
     *
     * @return void
     */
    public function bumpStateVersion(): void
    {
        // A bulk write bumps once at the end.
        if (UserStateObserver::isSuppressed($this->getKey())) {
            return;
        }

        $this->increment('state_version');

        PublishUserStateChange::dispatch($this->getKey())->afterCommit();
    }

    /**
     * Runs a bulk write as a single change to the user's state.
     *
     * @param callable $bulkWrite
     *
     * @return mixed
     */
    public function withSingleStateBump(callable $bulkWrite): mixed
    {
        UserStateObserver::suppress($this->getKey());

        try {
            return $bulkWrite();
        } finally {
            UserStateObserver::release($this->getKey());
            $this->bumpStateVersion();
            EvaluateAchievementsJob::dispatch($this)->afterCommit();
        }
    }

    /**
     * Eager-loads the standard profile relations onto a user query.
     *
     * @param Builder $query
     * @param ?User   $authUser
     *
     * @return Builder
     */
    public function scopeWithProfileEagerLoad(Builder $query, ?User $authUser = null): Builder
    {
        $query->with([
            'achievements' => function ($query) {
                $query->with(['media']);
            },
            'activeTimeout',
            'media',
        ])
            ->withCount(['followers', 'following', 'mediaRatings', 'achievements']);

        if ($authUser !== null) {
            $query->withExists(['followers as isFollowed' => function ($query) use ($authUser) {
                $query->where('user_id', '=', $authUser->id);
            }]);
        }

        return $query;
    }

    /**
     * Loads the standard profile relations onto a hydrated user model.
     *
     * @param ?User $authUser
     *
     * @return self
     */
    public function loadProfileEagerLoad(?User $authUser = null): self
    {
        $this->load([
            'achievements' => function ($query) {
                $query->with(['media']);
            },
            'activeTimeout',
            'media',
        ])
            ->loadCount(['followers', 'following', 'mediaRatings', 'achievements']);

        if ($authUser !== null) {
            $this->loadExists(['followers as isFollowed' => function ($query) use ($authUser) {
                $query->where('user_id', '=', $authUser->id);
            }]);
        }

        return $this;
    }

    /**
     * Returns the content of the calendar generated from the user's reminders.
     *
     * @param Carbon $startDate
     * @param Carbon $endDate
     *
     * @return string
     */
    public function getCalendar(Carbon $startDate, Carbon $endDate): string
    {
        $reminders = $this->reminders;

        // Find the location of cached data
        $lastUpdated = $reminders->max('updated_at')?->timestamp ?? 0;
        $cacheKey = UserReminder::TABLE_NAME . '-id_' . $this->id . '-last_updated-' . $lastUpdated;

        // Retrieve or save cached result
        return Cache::remember($cacheKey, self::CACHE_KEY_CALENDAR_SECONDS, function () use ($reminders, $startDate, $endDate) {
            $appName = config('app.name');
            $appDomain = config('app.domain');
            $appLocale = config('app.locale');
            $productIdentifier = '-//' . $appName . '//' . $appName . '//' . strtoupper($appLocale);

            $calendar = Calendar::create($appName)
                ->description(__('The :x calendar group contains all reminders you have subscribed to in the :x app.', ['x' => config('app.name')]))
                ->productIdentifier($productIdentifier)
                ->refreshInterval(UserReminder::CAL_REFRESH_INTERVAL)
                ->appendProperty(TextProperty::create('CALSCALE', 'GREGORIAN'))
                ->appendProperty(TextProperty::create('X-APPLE-CALENDAR-COLOR', '#FF9300'))
                ->appendProperty(TextProperty::create('COLOR', 'orange'))
                ->appendProperty(
                    TextProperty::create('ORGANIZER', 'reminder@' . $appDomain)
                        ->addParameter(Parameter::create('CN', $appName))
                );

            foreach ($reminders as $reminder) {
                if ($reminder->remindable instanceof LiveAction) {
                    foreach ($reminder->remindable->calendarEvents($startDate, $endDate) as $calendarEvent) {
                        $calendar->event($calendarEvent);
                    }

                    continue;
                }

                /** @var Anime|null $anime */
                $anime = $reminder->remindable;

                if ($anime === null) {
                    continue;
                }

                foreach ($anime->episodes as $episode) {
                    // Generate a deterministic UID instead of random UUID
                    $uniqueIdentifier = 'episode-' . $episode->id . '@' . $appDomain;

                    if ($episode->number != $episode->number_total) {
                        $eventName = __(':title Episode :number (:total_number)', ['title' => $anime->title, 'number' => $episode->number, 'total_number' => $episode->number_total]);
                    } else {
                        $eventName = __(':title Episode :number', ['title' => $anime->title, 'number' => $episode->number]);
                    }

                    // Create event
                    $calendarEvent = Event::create($eventName)
                        ->description($episode->synopsis ?? $anime->synopsis ?? '')
                        ->organizer('reminder@' . $appDomain, $appName)
                        ->startsAt($episode->started_at)
                        ->endsAt($episode->ended_at)
                        ->uniqueIdentifier($uniqueIdentifier)
                        // An API request resolves the route key to the id.
                        ->appendProperty(TextProperty::create('URL', route('anime.details', $anime->slug)))
                        ->appendProperty(TextProperty::create('X-APPLE-TRAVEL-ADVISORY-BEHAVIOR', 'AUTOMATIC'));

                    // Prebuild alert messages with deterministic UIDs
                    $alerts = [
                        [
                            'minutes' => UserReminder::CAL_FIRST_ALERT_MINUTES,
                            'message' => __(':event starts in :x minutes.', ['event' => $eventName, 'x' => UserReminder::CAL_FIRST_ALERT_MINUTES]),
                        ],
                        [
                            'minutes' => UserReminder::CAL_SECOND_ALERT_MINUTES,
                            'message' => __(':event starts in :x minutes.', ['event' => $eventName, 'x' => UserReminder::CAL_SECOND_ALERT_MINUTES]),
                        ],
                        [
                            'minutes' => UserReminder::CAL_THIRD_ALERT_DAY,
                            'message' => __(':event starts in :x day.', ['event' => $eventName, 'x' => UserReminder::CAL_THIRD_ALERT_DAY]),
                        ],
                    ];

                    foreach ($alerts as $i => $alertData) {
                        $calendarEvent->alert(
                            Alert::minutesBeforeStart($alertData['minutes'])
                                ->message($alertData['message'])
                                ->appendProperty(TextProperty::create('UID', 'alert-' . $episode->id . '-' . $i . '@' . $appDomain))
                        );
                    }

                    // Add event to the calendar
                    $calendar->event($calendarEvent);
                }
            }

            // Export calendar
            return $calendar->get();
        });
    }

    /**
     * Returns a boolean indicating whether the user has watched the given episode.
     *
     * @param Episode $episode The episode to be searched for in the user's watched list.
     *
     * @return bool
     */
    public function hasWatched(Episode $episode): bool
    {
        return $this->userWatchedEpisodes()
            ->completed()
            ->where('episode_id', $episode->id)
            ->exists();
    }

    /**
     * Returns a boolean indicating whether the user has watched the given season.
     *
     * @param Season $season The season to be searched for in the user's watched list.
     *
     * @return bool
     */
    public function hasWatchedSeason(Season $season): bool
    {
        return $this->watchedEpisodeCount($season) === $season->episodes()->withoutGlobalScopes()->count();
    }

    /**
     * The number of episodes of a season the user has watched.
     *
     * @param Season $season
     *
     * @return int
     */
    public function watchedEpisodeCount(Season $season): int
    {
        return $this->userWatchedEpisodes()
            ->completed()
            ->whereIn('episode_id', $season->episodes()->withoutGlobalScopes()->select('id'))
            ->distinct()
            ->count('episode_id');
    }

    /**
     * Returns the user's watched Episode models.
     *
     * @return BelongsToMany
     */
    public function episodes(): BelongsToMany
    {
        return $this->belongsToMany(Episode::class, UserWatchedEpisode::class, 'user_id', 'episode_id')
            ->withTimestamps();
    }

    /**
     * Returns the user's UserWatchedEpisode models.
     *
     * @return HasMany
     */
    public function userWatchedEpisodes(): HasMany
    {
        return $this->hasMany(UserWatchedEpisode::class);
    }

    /**
     * Returns the user's chapter reads.
     *
     * @return HasMany
     */
    public function userReadChapters(): HasMany
    {
        return $this->hasMany(UserReadChapter::class);
    }

    /**
     * Returns the user's volume reads.
     *
     * @return HasMany
     */
    public function userReadVolumes(): HasMany
    {
        return $this->hasMany(UserReadVolume::class);
    }

    /**
     * Returns the number of episodes the user watched of each of the given anime.
     *
     * @param Collection $animeIDs
     *
     * @return Collection
     */
    public function watchedEpisodeCounts(Collection $animeIDs): Collection
    {
        if ($animeIDs->isEmpty()) {
            return collect();
        }

        return UserWatchedEpisode::completed()
            ->where(UserWatchedEpisode::TABLE_NAME . '.user_id', '=', $this->id)
            ->join(Episode::TABLE_NAME, Episode::TABLE_NAME . '.id', '=', UserWatchedEpisode::TABLE_NAME . '.episode_id')
            ->join(Season::TABLE_NAME, Season::TABLE_NAME . '.id', '=', Episode::TABLE_NAME . '.season_id')
            ->whereIn(Season::TABLE_NAME . '.anime_id', $animeIDs)
            ->groupBy(Season::TABLE_NAME . '.anime_id')
            ->selectRaw(Season::TABLE_NAME . '.anime_id as anime_id, COUNT(DISTINCT ' . UserWatchedEpisode::TABLE_NAME . '.episode_id) as watched_count')
            ->pluck('watched_count', 'anime_id');
    }

    /**
     * Returns the user's UserWatchedEpisode models that rewatch an episode.
     *
     * @return HasMany
     */
    public function userRewatchedEpisodes(): HasMany
    {
        return $this->hasMany(UserWatchedEpisode::class)
            ->completed()
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from(UserWatchedEpisode::TABLE_NAME . ' as earlier_viewings')
                    ->whereColumn('earlier_viewings.user_id', '=', UserWatchedEpisode::TABLE_NAME . '.user_id')
                    ->whereColumn('earlier_viewings.episode_id', '=', UserWatchedEpisode::TABLE_NAME . '.episode_id')
                    ->whereColumn('earlier_viewings.id', '<', UserWatchedEpisode::TABLE_NAME . '.id')
                    ->whereNotNull('earlier_viewings.completed_at');
            });
    }

    /**
     * Get the user's up-next episodes.
     *
     * @param null|string $modelId
     *
     * @return Builder
     */
    public function up_next_episodes(?string $modelId = null): Builder
    {
        $subquery = Episode::join(Season::TABLE_NAME, Episode::TABLE_NAME . '.season_id', '=', Season::TABLE_NAME . '.id')
            ->join(Anime::TABLE_NAME, Season::TABLE_NAME . '.anime_id', '=', Anime::TABLE_NAME . '.id')
            ->join(UserLibrary::TABLE_NAME, function ($join) use ($modelId) {
                $join->on(UserLibrary::TABLE_NAME . '.trackable_id', '=', Anime::TABLE_NAME . '.id')
                    ->where(UserLibrary::TABLE_NAME . '.trackable_type', '=', Anime::class)
                    ->when($modelId, function($query) use ($modelId) {
                        $query->where(UserLibrary::TABLE_NAME . '.trackable_id', '=', $modelId);
                    })
                    ->where(UserLibrary::TABLE_NAME . '.user_id', '=', $this->id)
                    ->where(UserLibrary::TABLE_NAME . '.status', '=', UserLibraryStatus::InProgress)
                    ->whereNull(UserLibrary::TABLE_NAME . '.deleted_at');
            })
            ->leftJoin(UserWatchedEpisode::TABLE_NAME, function ($join) {
                $join->on(UserWatchedEpisode::TABLE_NAME . '.episode_id', '=', Episode::TABLE_NAME . '.id')
                    ->where(UserWatchedEpisode::TABLE_NAME . '.user_id', '=', $this->id)
                    ->whereNotNull(UserWatchedEpisode::TABLE_NAME . '.completed_at');
            })
            ->whereNull(UserWatchedEpisode::TABLE_NAME . '.id') // Episode is not watched to completion
            ->where(Episode::TABLE_NAME . '.started_at', '<=', now()) // Episode has already aired
            ->select([DB::raw('MIN(' . Episode::TABLE_NAME . '.id) as episode_id'), Season::TABLE_NAME . '.anime_id'])
            ->groupBy(Season::TABLE_NAME . '.anime_id');

        return Episode::with([
            'anime' => function ($query) {
                $query->with(['media', 'translation']);
            },
            'media',
            'season' => function ($query) {
                $query->with(['translation']);
            },
            'translation'
        ])
            ->joinSub($subquery, 'subquery', function ($join) {
                $join->on(Episode::TABLE_NAME . '.id', '=', 'subquery.episode_id');
            })
            ->orderBy(Episode::TABLE_NAME . '.started_at');
    }

    /**
     * Get the user's watched episodes.
     *
     * @param null|string $modelId
     *
     * @return Builder
     */
    public function watched_episodes(?string $modelId = null): Builder
    {
        $latestViewings = UserWatchedEpisode::where('user_id', '=', $this->id)
            ->completed()
            ->groupBy('episode_id')
            ->selectRaw('episode_id, MAX(completed_at) as last_watched_at');

        return Episode::select([Episode::TABLE_NAME . '.*', 'latest_viewings.last_watched_at'])
            ->joinSub($latestViewings, 'latest_viewings', function ($join) {
                $join->on('latest_viewings.episode_id', '=', Episode::TABLE_NAME . '.id');
            })
            ->when($modelId, function ($query) use ($modelId) {
                $query->whereHas(Season::TABLE_NAME . '.anime', function ($q) use ($modelId) {
                    $q->where(Anime::TABLE_NAME . '.id', $modelId);
                });
            })
            ->where(Episode::TABLE_NAME . '.started_at', '<=', now())
            ->orderBy('latest_viewings.last_watched_at', 'desc')
            ->orderBy(Episode::TABLE_NAME . '.id', 'desc')
            ->with([
                'anime' => fn ($q) => $q->with(['media', 'translation']),
                'media',
                'season' => fn ($q) => $q->with(['translation']),
                'translation'
            ]);
    }

    /**
     * Returns the achievements unlocked by the user.
     *
     * @return BelongsToMany
     */
    public function achievements(): BelongsToMany
    {
        return $this->belongsToMany(Achievement::class, UserAchievement::class)
            ->withTimestamps();
    }

    /**
     * Returns the decoration drawn around the user's profile image.
     *
     * @return ProfileDecoration|null
     */
    public function profileDecoration(): ?ProfileDecoration
    {
        return app(ProfileDecorations::class)->find($this->profile_decoration_id);
    }

    /**
     * Returns the decoration drawn over the user's banner.
     *
     * @return ProfileDecoration|null
     */
    public function bannerDecoration(): ?ProfileDecoration
    {
        return app(ProfileDecorations::class)->find($this->banner_decoration_id);
    }

    /**
     * Returns the sticker packs owned by the user.
     *
     * @return BelongsToMany
     */
    public function stickerPacks(): BelongsToMany
    {
        return $this->belongsToMany(StickerPack::class, UserStickerPack::class)
            ->withTimestamps();
    }

    /**
     * Returns the emoji packs owned by the user.
     *
     * @return BelongsToMany
     */
    public function emojiPacks(): BelongsToMany
    {
        return $this->belongsToMany(EmojiPack::class, UserEmojiPack::class)
            ->withTimestamps();
    }

    /**
     * Returns the GIFs favorited by the user.
     *
     * @return HasMany
     */
    public function favoriteGifs(): HasMany
    {
        return $this->hasMany(UserFavoriteGif::class);
    }

    /**
     * Returns the user's favorite GIFs as the pickers show them, newest first.
     *
     * @return array
     */
    public function favoriteGifItems(): array
    {
        return GifDimensions::addTo($this->favoriteGifs()
            ->latest()
            ->get()
            ->map(fn (UserFavoriteGif $gif) => [
                'id' => (string) $gif->id,
                'url' => $gif->url,
                'previewUrl' => GifProxyUrl::display($gif->url),
                'description' => $gif->description ?? '',
            ])
            ->all());
    }

    /**
     * Adds or removes the GIF with the given URL from the user's favorites.
     *
     * @param string      $url
     * @param string|null $description
     *
     * @return bool Whether the GIF is favorited after the toggle.
     */
    public function toggleFavoriteGif(string $url, ?string $description): bool
    {
        $gif = $this->favoriteGifs()->firstWhere('url', '=', $url);

        if ($gif !== null) {
            $gif->delete();

            return false;
        }

        $this->favoriteGifs()->create(['url' => $url, 'description' => $description]);

        return true;
    }

    /**
     * Returns the posts the user bookmarked.
     *
     * @return MorphToMany
     */
    public function bookmarkedPosts(): MorphToMany
    {
        return $this->morphedByMany(Post::class, 'bookmarkable', UserBookmark::TABLE_NAME)
            ->withPivot('id')
            ->withTimestamps();
    }

    /**
     * Returns the posts the user liked.
     *
     * @return MorphToMany
     */
    public function likedPosts(): MorphToMany
    {
        return $this->morphedByMany(Post::class, 'reactable', Reaction::TABLE_NAME)
            ->wherePivot('reaction_type', '=', ReactionType::Heart)
            ->withPivot('id')
            ->withTimestamps();
    }

    /**
     * Adds or removes a bookmark of the given post.
     *
     * @param Post $post
     *
     * @return bool Whether the post is bookmarked after the toggle.
     */
    public function toggleBookmark(Post $post): bool
    {
        return $this->bookmarkedPosts()->toggle($post)['attached'] !== [];
    }

    /**
     * Returns the posts the user hasn't published yet.
     *
     * @return HasMany
     */
    public function postDrafts(): HasMany
    {
        return $this->hasMany(PostDraft::class);
    }

    /**
     * Returns the rooms the user started.
     *
     * @return HasMany
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    /**
     * Whether the author of the conversation lets the user reply.
     *
     * @param int                 $rootID
     * @param PostReplyPermission $permission
     *
     * @return bool
     */
    public function canReplyInConversation(int $rootID, PostReplyPermission $permission): bool
    {
        return $this->conversationAccess[$rootID] ??= $this->loadConversationAccess($rootID, $permission);
    }

    /**
     * Loads whether the author of the conversation lets the user reply.
     *
     * @param int                 $rootID
     * @param PostReplyPermission $permission
     *
     * @return bool
     */
    private function loadConversationAccess(int $rootID, PostReplyPermission $permission): bool
    {
        $rootPost = Post::select(['id', 'user_id'])->find($rootID);

        if ($rootPost === null) {
            return false;
        }

        if ((int) $rootPost->user_id === $this->id) {
            return true;
        }

        if ($permission->is(PostReplyPermission::Verified) && $this->is_verified) {
            return true;
        }

        $isMentioned = $rootPost->mentionModels()
            ->where('recipient_type', '=', $this->getMorphClass())
            ->where('recipient_id', '=', $this->id)
            ->exists();

        if ($isMentioned) {
            return true;
        }

        $followedByAuthor = UserFollow::where('user_id', '=', $rootPost->user_id)
            ->where('followable_type', '=', $this->getMorphClass());

        return match ($permission->value) {
            PostReplyPermission::Following => $followedByAuthor->where('followable_id', '=', $this->id)->exists(),
            PostReplyPermission::FollowingNetwork => $followedByAuthor->clone()->where('followable_id', '=', $this->id)->exists()
                || UserFollow::whereIn('user_id', $followedByAuthor->select('followable_id'))
                    ->where('followable_type', '=', $this->getMorphClass())
                    ->where('followable_id', '=', $this->id)
                    ->exists(),
            default => false,
        };
    }

    /**
     * Returns the user-achievement pivot records for the user.
     *
     * @return HasMany
     */
    public function userAchievements(): HasMany
    {
        return $this->hasMany(UserAchievement::class);
    }

    /**
     * The name passkey managers show for the user's passkeys.
     *
     * @return string
     */
    public function getPasskeyDisplayName(): string
    {
        return $this->username ?? $this->slug;
    }

    /**
     * The account name passkey managers show for the user's passkeys.
     *
     * @return string
     */
    public function getPasskeyUsername(): string
    {
        return $this->email ?? $this->slug;
    }

    /**
     * Replaces the remember token.
     *
     * @return void
     */
    public function cycleRememberToken(): void
    {
        auth()->guard('web')->getProvider()->updateRememberToken($this, Str::random(60));
    }

    /**
     * Creates a new session attribute for the user.
     *
     * Available options:
     * - `ip_address`: the IP address used to create the session, request IP is used by default.
     * - `platform`: the user's platform, null by default.
     * - `platform_version`: version of the user's platform, null by default.
     * - `device_vendor`: vendor of the user's device, null by default.
     * - `device_model`: model of the user's device, null by default.
     * - `retrieve_location`: should a job be dispatched to fetch location details, true by default.
     * - `notify`: should the user be notified of the new session, true by default.
     *
     * @param Session|PersonalAccessToken $model
     * @param array                       $options
     * @param bool                        $notify
     *
     * @return SessionAttribute
     */
    public function createSessionAttributes(Session|PersonalAccessToken $model, array $options = [], bool $notify = false): SessionAttribute
    {
        $options = new OptionsBag($options);

        // Determine the IP address to use
        $ipAddress = $options->get('ip_address');

        if ($ipAddress === null) {
            $ipAddress = request()->ip();
        }

        $sessionAttribute = $model->sessionAttribute()->create([
            'ip_address' => $ipAddress,
            'platform' => $options->get('platform'),
            'platform_version' => $options->get('platform_version'),
            'device_vendor' => $options->get('device_vendor'),
            'device_model' => $options->get('device_model'),
            'app_source' => $options->get('app_source') ?? $this->resolveAppSource(),
        ]);

        // Dispatch job to retrieve location
        if ($options->get('retrieve_location', true)) {
            dispatch(new FetchSessionLocation($sessionAttribute));
        }

        // Send notification
        if ($notify) {
            $this->notify(new NewSession($sessionAttribute));
        }

        return $sessionAttribute;
    }

    /**
     * Creates a new session attribute for the web session with the current browser's platform and device.
     *
     * @param Session $session
     * @param bool    $notify
     *
     * @return SessionAttribute
     */
    public function createBrowserSessionAttributes(Session $session, bool $notify = false): SessionAttribute
    {
        $browser = Browser::detect();

        return $this->createSessionAttributes($session, [
            'platform' => $browser->platformFamily(),
            'platform_version' => $browser->platformVersion(),
            'device_vendor' => $browser->deviceFamily(),
            'device_model' => $browser->deviceModel(),
        ], $notify);
    }

    /**
     * Resolves a human-readable source label for the client that made the current request.
     *
     * @return string
     */
    private function resolveAppSource(): string
    {
        $request = request();
        $userAgent = parse_user_agent($request->userAgent());

        if (($userAgent['bundle'] ?? null) === config('app.ios.bundle_id')) {
            return 'Kurozora for iOS';
        }

        if ($jwt = $request->header('X-API-Key')) {
            return APIClientToken::where('token', $jwt)->value('name') ?? 'Third-party client';
        }

        return 'Web browser';
    }

    /**
     * Get the entity's notifications.
     *
     * @return MorphMany
     */
    public function notifications(): MorphMany
    {
        return $this->morphMany(Notification::class, 'notifiable')->latest();
    }

    /**
     * Whether the user has notifications they haven't read.
     *
     * @return bool
     */
    public function hasUnreadNotifications(): bool
    {
        return once(fn () => $this->unreadNotifications()->exists());
    }

    /**
     * Get the user's recaps.
     *
     * @return HasMany
     */
    public function recaps(): HasMany
    {
        return $this->hasMany(Recap::class);
    }

    /**
     * Returns the moderation timeouts issued against the user, latest first.
     *
     * @return HasMany
     */
    public function timeouts(): HasMany
    {
        return $this->hasMany(Timeout::class)
            ->latest();
    }

    /**
     * Returns the timeout currently in effect for the user, if any.
     *
     * @return HasOne
     */
    public function activeTimeout(): HasOne
    {
        return $this->hasOne(Timeout::class)
            ->active()
            ->latestOfMany();
    }

    /**
     * Whether the account may suggest changes to the catalog.
     *
     * @return bool
     */
    public function canContribute(): bool
    {
        return $this->hasVerifiedEmail() && $this->parent_id === null;
    }

    /**
     * Whether the user can open contribution pages besides their own contributions.
     *
     * @return bool
     */
    public function hasMoreContributionPages(): bool
    {
        return $this->can('use-staff-tools') || ($this->can('review-contributions') && $this->cannot('edit-catalog'));
    }

    /**
     * The tier that applies to the account's changes.
     *
     * @return ContributorTier
     */
    public function effectiveContributorTier(): ContributorTier
    {
        $tier = $this->contributor_tier?->value ?? ContributorTier::Newcomer;
        $accountDays = $this->created_at?->diffInDays(now()) ?? 0;

        if (!$this->hasVerifiedEmail()) {
            return ContributorTier::Newcomer();
        }

        foreach ([ContributorTier::Trusted, ContributorTier::Contributor] as $candidateTier) {
            if ($tier >= $candidateTier && $accountDays >= ContributorTier::fromValue($candidateTier)->minimumAccountDays()) {
                return ContributorTier::fromValue($candidateTier);
            }
        }

        return ContributorTier::Newcomer();
    }

    /**
     * Indicates whether the user is currently serving a moderation timeout.
     *
     * @return bool
     */
    public function isTimedOut(): bool
    {
        if ($this->relationLoaded('activeTimeout')) {
            return $this->activeTimeout !== null && $this->activeTimeout->isActive();
        }

        return $this->timeouts()->active()->exists();
    }

    /**
     * Checks the cooldown whether the user can do an anime import.
     *
     * @return bool
     */
    public function canDoAnimeImport(): bool
    {
        if (!$this->anime_imported_at) {
            return true;
        }

        if ($this->anime_imported_at > now()->subDays(config('import.cooldown_in_days'))) {
            return false;
        }

        return true;
    }

    /**
     * Checks the cooldown whether the user can do a manga import.
     *
     * @return bool
     */
    public function canDoMangaImport(): bool
    {
        if (!$this->manga_imported_at) {
            return true;
        }

        if ($this->manga_imported_at > now()->subDays(config('import.cooldown_in_days'))) {
            return false;
        }

        return true;
    }

    /**
     * Returns the APN token(s) for the user.
     *
     * @return array
     */
    public function routeNotificationForApn(): array
    {
        $tokenIDs = $this->tokens()
            ->pluck('token');

        $apnDeviceToken = SessionAttribute::whereIn('model_id', $tokenIDs)
            ->get()
            ->filter(function (SessionAttribute $sessionAttribute) {
                return $sessionAttribute->apn_device_token != null;
            })
            ->unique('apn_device_token')
            ->pluck('apn_device_token');

        return $apnDeviceToken->toArray();
    }

    /**
     * Returns the email address that receives the user's mail notifications.
     *
     * @return null|string
     */
    public function routeNotificationForMail(): ?string
    {
        return $this->email_suspended ? null : $this->email;
    }

    /**
     * Returns the push subscriptions of the user's browsers that are still signed in.
     *
     * @return EloquentCollection
     */
    public function routeNotificationForWebPush(): EloquentCollection
    {
        return $this->pushSubscriptions()
            ->signedIn($this)
            ->get();
    }

    /**
     * Returns the store receipts of the user.
     *
     * @return HasMany
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(UserReceipt::class, 'user_id', 'uuid');
    }

    /**
     * Send the email verification notification.
     *
     * @return void
     */
    public function sendEmailVerificationNotification(): void
    {
        // Force root url, because the API will send the request from the API subdomain.
        URL::useOrigin(config('app.url'));

        // Notify user
        $this->notify(new VerifyEmailNotification);
    }

    /**
     * Send the password reset notification.
     *
     * @param string $token
     *
     * @return void
     */
    public function sendPasswordResetNotification($token): void
    {
        // Force root url, because the API will send the request from the API subdomain.
        URL::useOrigin(config('app.url'));

        // Notify user
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * Convert the model to its sitemap representation.
     *
     * @return \Spatie\Sitemap\Tags\Url|string|array
     */
    public function toSitemapTag(): \Spatie\Sitemap\Tags\Url|string|array
    {
        return \Spatie\Sitemap\Tags\Url::create(route('profile.details', $this))
            ->setChangeFrequency('daily')
            ->setLastModificationDate($this->updated_at);
    }

    public function repostsReceived(): HasMany
    {
        return $this->posts()
            ->whereHas('reposts');
    }

    public function repliesReceived(): HasMany
    {
        return $this->posts()
            ->whereHas('replies');
    }

    public function heartsReceived(): HasMany
    {
        return $this->posts()
            ->where('reactions_count', '>', 0);
    }

    public function libraryCompleted(): HasMany
    {
        return $this->library()
            ->where('status', '=', UserLibraryStatus::Completed);
    }

    public function libraryInProgress(): HasMany
    {
        return $this->library()
            ->where('status', '=', UserLibraryStatus::InProgress);
    }

    public function libraryPlanning(): HasMany
    {
        return $this->library()
            ->where('status', '=', UserLibraryStatus::Planning);
    }

    public function libraryDropped(): HasMany
    {
        return $this->library()
            ->where('status', '=', UserLibraryStatus::Dropped);
    }

    /**
     * Whether the user can engage with the given user (follow, heart, reply, repost).
     *
     * @param User $other
     * @return bool
     */
    public function canInteractWith(User $other): bool
    {
        if ($this->id === $other->id) {
            return true;
        }

        return !$this->hasBlocked($other) && !$this->isBlockedBy($other);
    }

    /**
     * Eloquent builder scope that limits the query to users mutually visible to the given user.
     *
     * Hides users that the given user has blocked, and users that have blocked the given user.
     *
     * @param Builder $query
     * @param User|null $user
     * @return Builder
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user === null) {
            return $query;
        }

        return $query
            ->whereNotBlockedBy($user)
            ->whereNotBlocking($user);
    }

    /**
     * Eloquent builder scope that ranks users with reputation from most to least.
     *
     * @param Builder $query
     *
     * @return Builder
     */
    public function scopeRankedByReputation(Builder $query): Builder
    {
        return $query->where('reputation_count', '>', 0)
            ->orderByDesc('reputation_count')
            ->orderBy('id');
    }

    /**
     * The user's place among users with reputation.
     *
     * @return int|null
     */
    public function reputationRank(): ?int
    {
        if ($this->reputation_count <= 0) {
            return null;
        }

        return static::where('reputation_count', '>', $this->reputation_count)
            ->orWhere(function ($query) {
                $query->where('reputation_count', '=', $this->reputation_count)
                    ->where('id', '<', $this->id);
            })
            ->count() + 1;
    }
}
