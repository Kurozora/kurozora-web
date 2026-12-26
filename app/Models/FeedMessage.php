<?php

namespace App\Models;

use App\Enums\MentionableType;
use App\Enums\ReactionType;
use App\Jobs\ResolveLinkPreviewJob;
use App\Notifications\NewFeedMessageReply;
use App\Notifications\NewFeedMessageReShare;
use App\Parsers\HashtagParser;
use App\Parsers\MentionParser;
use App\Support\GlyphCatalog;
use App\Traits\Model\Reactable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Scout\Searchable;
use Markdown;

class FeedMessage extends KModel
{
    use HasFactory,
        Reactable,
        Searchable;

    // Table name
    const string TABLE_NAME = 'feed_messages';
    protected $table = self::TABLE_NAME;

    // Text limit on body
    const int MAX_CONTENT_LENGTH = 280;
    const int MAX_CONTENT_LENGTH_PRO = 500;
    const int MAX_CONTENT_LENGTH_PLUS = 1000;

    /**
     * The client-supplied mention candidates for the pending save.
     *
     * @var array|null
     */
    public ?array $mentionCandidates = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'is_nsfw' => 'bool',
            'is_pinned' => 'bool',
            'is_reply' => 'bool',
            'is_reshare' => 'bool',
            'is_spoiler' => 'bool',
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

        static::saving(function (FeedMessage $feedMessage) {
            // Pre-populate id, otherwise MentionParser can't
            // associate the FeedMessage model to a mentioned
            // model. We could of course move the parsing logic
            // to the `saved` static method, but then the parsed
            // content won't be available by the time we use the
            // created model. Also, one less query this way.
            if (empty($feedMessage->id)) {
                $id = FeedMessage::max('id');
                $feedMessage->id = (int)$id + 1;
            }

            // Strip HTML tags
            $feedMessage->content = strip_tags(trim($feedMessage->content));

            // Parse mentions
            $parser = new MentionParser($feedMessage, $feedMessage->mentionCandidates ?? []);
            $feedMessage->content_markdown = $parser->parse($feedMessage->content);

            // Render markdown
            $feedMessage->content_html = trim(Markdown::parse(nl2br($feedMessage->content_markdown)));

            // Keep the last non-image link for unfurling.
            $feedMessage->last_link = $feedMessage->lastLinkFrom($feedMessage->content);
        });

        static::saved(function (FeedMessage $feedMessage) {
            // Parse hashtags after the insert. feed_message_hashtags has a real foreign key.
            (new HashtagParser($feedMessage))->parse($feedMessage->content);

            if ($feedMessage->last_link !== null) {
                ResolveLinkPreviewJob::dispatch($feedMessage->last_link);
            }
        });
    }

    /**
     * Creates a feed message for the given user.
     *
     * @param User  $user
     * @param array $attributes
     *
     * @return FeedMessage
     * @throws AuthorizationException
     */
    static function createFor(User $user, array $attributes): FeedMessage
    {
        $parentID = $attributes['parent_id'] ?? null;
        $content = $attributes['content'] ?? null;
        $isReply = (bool) ($attributes['is_reply'] ?? false);
        $isReShare = (bool) ($attributes['is_reshare'] ?? false);
        $isSimpleReShare = $isReShare && trim((string) $content) === '';
        $parentMessage = null;

        if ($parentID !== null && ($isReply || $isReShare)) {
            $parentMessage = FeedMessage::with('user')->find($parentID);

            if ($parentMessage !== null && !$user->canInteractWith($parentMessage->user)) {
                throw new AuthorizationException(__('You are not allowed to engage with this user.'));
            }
        }

        if ($isSimpleReShare && $parentMessage !== null) {
            $alreadyReShared = $parentMessage->simpleReShares()
                ->where('user_id', '=', $user->id)
                ->exists();

            if ($alreadyReShared) {
                throw new AuthorizationException(__('You are not allowed to re-share a message more than once.'));
            }
        }

        $feedMessage = $user->feedMessages()->make([
            'parent_feed_message_id' => $parentID,
            'content' => $isSimpleReShare ? '' : $content,
            'is_nsfw' => (bool) ($attributes['is_nsfw'] ?? false),
            'is_pinned' => false,
            'is_reply' => $isReply,
            'is_reshare' => $isReShare,
            'is_spoiler' => (bool) ($attributes['is_spoiler'] ?? false),
        ]);
        $feedMessage->mentionCandidates = $attributes['mentions'] ?? [];
        $feedMessage->save();

        if ($parentMessage !== null && $parentMessage->user->id !== $user->id) {
            if ($isReply) {
                $parentMessage->user->notify(new NewFeedMessageReply($feedMessage));
            } else if ($isReShare) {
                $parentMessage->user->notify(new NewFeedMessageReShare($feedMessage));
            }
        }

        return $feedMessage;
    }

    /**
     * Returns the eager-load tree used by the message lockup template.
     *
     * @param ?User $authUser
     *
     * @return array
     */
    static function lockupEagerLoads(?User $authUser): array
    {
        $reactionsLoader = static::reactionsLoader($authUser);

        $userLoader = function (BelongsTo $belongsTo) use ($authUser) {
            $belongsTo->with(['media'])
                ->when($authUser, function ($query, $user) {
                    $query->withExists([
                        'followers as isFollowed' => function ($query) use ($user) {
                            $query->where('user_id', '=', $user->id);
                        },
                        'blockers as isBlocked' => function ($query) use ($user) {
                            $query->where('user_id', '=', $user->id);
                        },
                    ]);
                });
        };

        return array_filter([
            'user' => $userLoader,
            'reactions' => $reactionsLoader,
            'linkPreview',
            'mentionModels',
            'hashtags.media',
            'parentMessage' => function ($query) use ($userLoader, $reactionsLoader, $authUser) {
                $query->with(array_filter([
                    'user' => $userLoader,
                    'reactions' => $reactionsLoader,
                    'linkPreview',
                    'mentionModels',
                    'hashtags.media',
                ]));

                if ($authUser !== null) {
                    $query->withExists(['simpleReShares as isReShared' => function ($query) use ($authUser) {
                        $query->where('user_id', '=', $authUser->id);
                    }]);
                }
            },
        ]);
    }

    /**
     * Returns the reaction type to counter column map for the feed message.
     *
     * @return array
     */
    public static function reactionCountColumns(): array
    {
        return [
            ReactionType::Heart => 'hearts_count',
        ];
    }

    /**
     * Returns the column tracking the feed message's combined reaction count.
     *
     * @return string|null
     */
    public static function totalReactionCountColumn(): ?string
    {
        return 'reactions_count';
    }

    /**
     * Returns the allowed max content length of a feed message.
     *
     * @return int
     */
    static function maxContentLength(): int
    {
        return auth()->user()?->is_subscribed
            ? FeedMessage::MAX_CONTENT_LENGTH_PLUS
            : (auth()->user()?->is_pro ? FeedMessage::MAX_CONTENT_LENGTH_PRO : FeedMessage::MAX_CONTENT_LENGTH);
    }

    /**
     * Returns whether the feed message is a reply.
     *
     * @return bool
     */
    function isReply(): bool
    {
        return $this->parent_feed_message_id !== null && $this->is_reply;
    }

    /**
     * Returns the user that posted the feed message.
     *
     * @return BelongsTo
     */
    function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Returns the parent message to which the current message belongs.
     *
     * @return HasOne
     */
    function parentMessage(): HasOne
    {
        return $this->hasOne(FeedMessage::class, 'id', 'parent_feed_message_id');
    }

    /**
     * Returns all the feed messages that reply to this one.
     *
     * @return HasMany
     */
    function replies(): HasMany
    {
        return $this->hasMany(FeedMessage::class, 'parent_feed_message_id')
            ->where('is_reply', '=', true);
    }

    /**
     * Returns the parent feed message that this one re-shared.
     *
     * @return HasMany
     */
    function reShares(): HasMany
    {
        return $this->hasMany(FeedMessage::class, 'parent_feed_message_id')
            ->where('is_reshare', '=', true);
    }

    /**
     * Returns the simple re-shares of this feed message.
     *
     * @return HasMany
     */
    function simpleReShares(): HasMany
    {
        return $this->hasMany(FeedMessage::class, 'parent_feed_message_id')
            ->where('is_reshare', '=', true)
            ->where(function ($query) {
                $query->whereNull('content')
                    ->orWhere('content', '=', '');
            });
    }

    /**
     * Returns the quote re-shares of this feed message.
     *
     * @return HasMany
     */
    function quoteReShares(): HasMany
    {
        return $this->hasMany(FeedMessage::class, 'parent_feed_message_id')
            ->where('is_reshare', '=', true)
            ->whereNotNull('content')
            ->where('content', '!=', '');
    }

    /**
     * Returns the feed message hashtags the current feed message has.
     *
     * @return HasMany
     */
    public function feedMessageHashtags(): HasMany
    {
        return $this->hasMany(FeedMessageHashtag::class, 'feed_message_id');
    }

    /**
     * Returns the link preview the current feed message has.
     *
     * @return HasOne
     */
    public function linkPreview(): HasOne
    {
        return $this->hasOne(LinkPreview::class, 'url', 'last_link');
    }

    /**
     * The mentions in the feed message.
     *
     * @return MorphMany
     */
    public function mentionModels(): MorphMany
    {
        return $this->morphMany(Mention::class, 'model');
    }

    /**
     * The hashtags in the feed message.
     *
     * @return BelongsToMany
     */
    public function hashtags(): BelongsToMany
    {
        return $this->belongsToMany(Hashtag::class, FeedMessageHashtag::TABLE_NAME)
            ->withTimestamps();
    }

    /**
     * Returns the resolved candidate mentions for the client-side renderer.
     *
     * @return array
     */
    public function candidateMentionsForClient(): array
    {
        $result = [];

        foreach ($this->mentionModels as $mention) {
            $type = MentionableType::fromModelClass($mention->recipient_type);

            if ($type === null || $type->is(MentionableType::User)) {
                continue;
            }

            $result += Cache::remember(
                implode(':', ['feed:mention', $type->value, $mention->recipient_id, app()->getLocale()]),
                now()->addMinutes(10),
                fn () => static::resolveMentionForClient($type, $mention->recipient_id)
            );
        }

        return $result;
    }

    /**
     * Returns a mentioned title's link details keyed by lowercase slug.
     *
     * @param MentionableType $type
     * @param int             $id
     *
     * @return array
     */
    private static function resolveMentionForClient(MentionableType $type, int $id): array
    {
        $modelClass = $type->model();
        $instance = new $modelClass();
        $eagerLoads = match ($type->value) {
            MentionableType::Anime, MentionableType::Manga, MentionableType::Game, MentionableType::Song, MentionableType::Character => ['translation'],
            default => [],
        };
        $model = $instance->withoutGlobalScopesExceptSoftDeletes($modelClass::query())
            ->with($eagerLoads)
            ->find($id);

        if ($model === null) {
            return [];
        }

        return [
            Str::lower($model->slug) => [
                'title' => $type->displayName($model),
                'url' => route($type->routeName(), $model),
                'icon' => $type->icon(),
            ],
        ];
    }

    /**
     * Returns the message's hashtag icon URLs keyed by lowercase name.
     *
     * @return array
     */
    public function hashtagIconsForClient(): array
    {
        return $this->hashtags
            ->mapWithKeys(fn (Hashtag $hashtag) => [$hashtag->name => $hashtag->iconUrl()])
            ->filter()
            ->all();
    }

    /**
     * Returns the last non-image URL in the given content, for link unfurling.
     *
     * @param string $content
     *
     * @return string|null
     */
    protected function lastLinkFrom(string $content): ?string
    {
        preg_match_all('/https?:\/\/[^\s`<>\[\]()]+/', $content, $matches);

        $urls = array_filter($matches[0] ?? [], fn (string $url) => !preg_match('/\.(gif|png|jpe?g|webp)(\?.*)?$/i', $url));

        return $urls === [] ? null : rtrim(end($urls), '/');
    }

    /**
     * Returns the message's referenced stickers and custom emoji for client-side rendering.
     *
     * @return array
     */
    public function glyphsForClient(): array
    {
        preg_match_all('/:([\w+\-]+):/', (string) $this->content, $matches);

        $tokens = array_unique($matches[1] ?? []);

        if ($tokens === []) {
            return [];
        }

        return array_map(
            fn (array $glyph) => Arr::only($glyph, ['url', 'alt', 'staticUrl']),
            GlyphCatalog::find($tokens)
        );
    }

    /**
     * Returns the message's text without formatting, images and stickers.
     *
     * @return string
     */
    public function plainContent(): string
    {
        $text = preg_replace(
            ['/!\[[^\]]*\]\([^)]*\)/', '/\[([^\[\]]+)\]\([^)]*\)/', '/:[\w+\-]+:/', '/^\s*(?:[-*+]|\d+\.)\s+(?:\[[ xX]\]\s+)?/m', '/^[\s|:\-]+$/m'],
            ['', '$1', '', '', ''],
            (string) $this->content
        );
        $text = preg_replace_callback('/(?:\[\[|[『《])([\w\-]+)(?:\]\]|[』》])/u', fn (array $match) => str_replace('-', ' ', $match[1]), $text);

        return Str::squish(str_replace(['**', '__', '~~', '`', '*', '|'], ' ', $text));
    }

    /**
     * Whether the message has text to search.
     *
     * @return bool
     */
    public function shouldBeSearchable(): bool
    {
        return $this->plainContent() !== '';
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        $content = $this->plainContent();

        return [
            'id' => $this->id,
            'letter' => str_index($content),
            'content' => $content,
            'is_nsfw' => $this->is_nsfw,
            'created_at' => $this->created_at?->timestamp,
        ];
    }

    /**
     * Get the web search orders of the model.
     *
     * @return array
     */
    public static function webSearchOrders(): array
    {
        return [
            'created_at' => [
                'title' => __('Date'),
                'options' => [
                    'Default' => null,
                    'Newest' => 'desc',
                    'Oldest' => 'asc',
                ],
                'selected' => null,
            ],
        ];
    }

    /**
     * Get the web search filters of the model.
     *
     * @return array
     */
    public static function webSearchFilters(): array
    {
        return [];
    }

    /**
     * Loads everything the message lockup shows.
     *
     * @param Builder   $query
     * @param User|null $user
     *
     * @return Builder
     */
    public function scopeForLockup(Builder $query, ?User $user): Builder
    {
        return $query->with(static::lockupEagerLoads($user))
            ->withCount(['replies', 'reShares'])
            ->when($user, function ($query, $user) {
                $query->withExists(['simpleReShares as isReShared' => function ($query) use ($user) {
                    $query->where('user_id', '=', $user->id);
                }]);
            });
    }

    /**
     * Filters out the feed messages that are replies.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeNoReplies(Builder $query): Builder
    {
        return $query->where('is_reply', '=', false);
    }

    /**
     * Filters out the feed messages that are not replies.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeRepliesOnly(Builder $query): Builder
    {
        return $query->where('is_reply', '=', true);
    }

    /**
     * Limits the feed messages to those written by the given user and the users they follow.
     *
     * @param Builder $query
     * @param User    $user
     *
     * @return Builder
     */
    public function scopeFollowedBy(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $query) use ($user) {
            $query->where('user_id', '=', $user->id)
                ->orWhereIn('user_id', $user->following()->select(User::TABLE_NAME . '.id'));
        });
    }

    /**
     * Filters out feed messages whose author is mutually invisible to the given user.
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

        return $query->whereHas('user', function (Builder $query) use ($user): Builder {
            return $query->visibleTo($user);
        });
    }
}
