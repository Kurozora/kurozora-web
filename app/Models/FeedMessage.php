<?php

namespace App\Models;

use App\Enums\FeedMessageAudience;
use App\Enums\FeedMessageReplyPermission;
use App\Enums\MentionableType;
use App\Enums\ReactionType;
use App\Jobs\ResolveLinkPreviewJob;
use App\Notifications\NewFeedMessageReply;
use App\Notifications\NewFeedMessageReShare;
use App\Parsers\HashtagParser;
use App\Parsers\MentionParser;
use App\Support\GlyphCatalog;
use App\Traits\Model\HasViews;
use App\Traits\Model\Reactable;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Scout\Searchable;
use Markdown;

class FeedMessage extends KModel
{
    use HasFactory,
        HasViews,
        Reactable,
        Searchable;

    // Table name
    const string TABLE_NAME = 'feed_messages';
    protected $table = self::TABLE_NAME;

    // Text limit on body
    const int MAX_CONTENT_LENGTH = 280;
    const int MAX_CONTENT_LENGTH_PRO = 500;
    const int MAX_CONTENT_LENGTH_PLUS = 1000;

    // Number of images shown below the text
    const int MAX_IMAGE_COUNT = 4;

    // Number of messages loaded above a re-share of a quote of a quote
    const int MAX_PARENT_DEPTH = 3;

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
            'reply_permission' => FeedMessageReplyPermission::class,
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
            $parser = new MentionParser($feedMessage, [
                ...$feedMessage->existingMentionCandidates(),
                ...($feedMessage->mentionCandidates ?? []),
            ]);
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

            if ($parentMessage !== null) {
                static::authorizeResponse($user, $parentMessage, $isReply);
            }
        }

        if ($isSimpleReShare && $parentMessage !== null) {
            $alreadyReShared = $parentMessage->simpleReShares()
                ->where('user_id', '=', $user->id)
                ->exists();

            if ($alreadyReShared) {
                throw new AuthorizationException(__('You are not allowed to repost a post more than once.'));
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
            ...static::accessAttributes($user, $attributes, $isReply ? $parentMessage : null, $isSimpleReShare),
        ]);
        $feedMessage->mentionCandidates = $attributes['mentions'] ?? [];
        $feedMessage->save();

        if (!empty($attributes['poll']) && !$isReShare) {
            $feedMessage->attachPoll($attributes['poll']);
        }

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
     * Checks whether the user can reply to, re-share or quote the given message.
     *
     * @param User        $user
     * @param FeedMessage $parentMessage
     * @param bool        $isReply
     *
     * @return void
     * @throws AuthorizationException
     */
    private static function authorizeResponse(User $user, FeedMessage $parentMessage, bool $isReply): void
    {
        if (!$user->canInteractWith($parentMessage->user) || !$parentMessage->isVisibleTo($user)) {
            throw new AuthorizationException(__('You are not allowed to engage with this user.'));
        }

        if ($isReply && !$parentMessage->canBeRepliedToBy($user)) {
            throw new AuthorizationException(__('The author limited who can reply to this post.'));
        }

        if (!$isReply && !$parentMessage->canBeReShared()) {
            throw new AuthorizationException(__('Posts for followers can’t be reposted.'));
        }
    }

    /**
     * Returns who can see and reply to a new message.
     *
     * @param User             $user
     * @param array            $attributes
     * @param FeedMessage|null $repliedMessage
     * @param bool             $isSimpleReShare
     *
     * @return array
     */
    private static function accessAttributes(User $user, array $attributes, ?FeedMessage $repliedMessage, bool $isSimpleReShare): array
    {
        if ($repliedMessage !== null) {
            return [
                'root_feed_message_id' => $repliedMessage->conversationID(),
                'audience_user_id' => $repliedMessage->audience_user_id,
                'reply_permission' => $repliedMessage->reply_permission,
            ];
        }

        $isForFollowers = !$isSimpleReShare
            && (int) ($attributes['audience'] ?? FeedMessageAudience::Everyone) === FeedMessageAudience::Followers;

        return [
            'audience_user_id' => $isForFollowers ? $user->id : null,
            'reply_permission' => $isSimpleReShare
                ? FeedMessageReplyPermission::Everyone
                : (int) ($attributes['reply_permission'] ?? FeedMessageReplyPermission::Everyone),
        ];
    }

    /**
     * Returns the validation rules of who can see and reply to a new message.
     *
     * @return array
     */
    public static function accessRules(): array
    {
        return [
            'audience' => ['bail', 'sometimes', 'nullable', 'integer', Rule::in(FeedMessageAudience::getValues())],
            'reply_permission' => ['bail', 'sometimes', 'nullable', 'integer', Rule::in(FeedMessageReplyPermission::getValues())],
        ];
    }

    /**
     * Returns who can see the message.
     *
     * @return FeedMessageAudience
     */
    public function audience(): FeedMessageAudience
    {
        return $this->audience_user_id === null
            ? FeedMessageAudience::Everyone()
            : FeedMessageAudience::Followers();
    }

    /**
     * Whether the given user is part of the message's audience.
     *
     * @param User|null $user
     *
     * @return bool
     */
    public function isVisibleTo(?User $user): bool
    {
        if ($this->audience_user_id === null) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        return in_array($user->id, [(int) $this->audience_user_id, (int) $this->user_id], true)
            || UserFollow::where('user_id', '=', $user->id)
                ->where('followable_type', '=', $user->getMorphClass())
                ->where('followable_id', '=', $this->audience_user_id)
                ->exists();
    }

    /**
     * Whether the message can be re-shared and quoted.
     *
     * @return bool
     */
    public function canBeReShared(): bool
    {
        return $this->audience_user_id === null;
    }

    /**
     * Whether the author of the conversation lets the given user reply.
     *
     * @param User|null $user
     *
     * @return bool
     */
    public function canBeRepliedToBy(?User $user): bool
    {
        if ($user === null || $this->reply_permission->is(FeedMessageReplyPermission::Everyone)) {
            return true;
        }

        if ($this->root_feed_message_id === null && (int) $this->user_id === $user->id) {
            return true;
        }

        return $user->canReplyInConversation($this->root_feed_message_id ?? $this->id, $this->reply_permission);
    }

    /**
     * Adds a poll to the message.
     *
     * @param array $poll
     *
     * @return void
     */
    protected function attachPoll(array $poll): void
    {
        DB::transaction(function () use ($poll) {
            $this->poll()
                ->create(['ends_at' => now()->addMinutes((int) $poll['duration'])])
                ->options()
                ->createMany(collect($poll['options'])->values()->map(fn (string $title, int $position) => [
                    'position' => $position,
                    'title' => Str::squish(strip_tags($title)),
                ]));
        });
    }

    /**
     * Returns the validation rules of a new message's poll.
     *
     * @return array
     */
    public static function pollRules(): array
    {
        return [
            'poll' => ['bail', 'sometimes', 'nullable', 'array'],
            'poll.options' => ['bail', 'required_with:poll', 'array', 'min:' . FeedPoll::MIN_OPTIONS, 'max:' . FeedPoll::MAX_OPTIONS],
            'poll.options.*' => ['bail', 'required', 'string', 'max:' . FeedPollOption::MAX_LENGTH, 'distinct:ignore_case', 'regex:/^[^<>]*$/'],
            'poll.duration' => ['bail', 'required_with:poll', 'integer', Rule::in(FeedPoll::DURATIONS)],
        ];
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
        $pollLoader = fn (HasOne $poll) => $poll->with(FeedPoll::resultEagerLoads($authUser));

        return array_filter([
            'user' => $userLoader,
            'reactions' => $reactionsLoader,
            'poll' => $pollLoader,
            'linkPreview',
            'mentionModels',
            'hashtags.media',
            'parentMessage' => function ($query) use ($userLoader, $reactionsLoader, $pollLoader, $authUser) {
                $query->with(array_filter([
                    'user' => $userLoader,
                    'reactions' => $reactionsLoader,
                    'poll' => $pollLoader,
                    'linkPreview',
                    'mentionModels',
                    'hashtags.media',
                    'parentMessage.user.media',
                ]));

                $query->withinAudienceOf($authUser);

                if ($authUser !== null) {
                    $query->withExists(static::viewerStates($authUser));
                }
            },
        ]);
    }

    /**
     * Returns the existence checks of what the given user did with a message.
     *
     * @param User $user
     *
     * @return array
     */
    public static function viewerStates(User $user): array
    {
        return [
            'simpleReShares as isReShared' => fn ($query) => $query->where('user_id', '=', $user->id),
            'bookmarks as isBookmarked' => fn ($query) => $query->where('user_id', '=', $user->id),
        ];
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
     * Returns the number of characters in the given content, without its image links.
     *
     * @param string $content
     *
     * @return int
     */
    static function contentLength(string $content): int
    {
        $text = preg_replace('/^\h*https?:\/\/\S+\.(?:gif|png|jpe?g|webp)(?:\?\S*)?\h*$/im', '', $content, self::MAX_IMAGE_COUNT);

        return mb_strlen(trim((string) $text));
    }

    /**
     * Returns the validation rule that limits the length of a feed message's content.
     *
     * @return Closure
     */
    static function contentLengthRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $maxLength = self::maxContentLength();

            if (self::contentLength((string) $value) > $maxLength) {
                $fail('validation.max.string')->translate(['max' => $maxLength]);
            }
        };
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
     * Returns the poll of the feed message.
     *
     * @return HasOne
     */
    public function poll(): HasOne
    {
        return $this->hasOne(FeedPoll::class)
            ->chaperone('feedMessage');
    }

    /**
     * Returns the bookmarks of the feed message.
     *
     * @return HasMany
     */
    public function bookmarks(): HasMany
    {
        return $this->hasMany(FeedMessageBookmark::class);
    }

    /**
     * Counts one view a day of each given feed message for the visitor.
     *
     * @param int[]       $ids
     * @param string|null $ip
     *
     * @return void
     */
    public static function recordViews(array $ids, ?string $ip): void
    {
        if ($ip === null) {
            return;
        }

        try {
            // Without the lock, requests sent at the same time would all count.
            Cache::lock('feed-message-views:' . $ip, 10)->block(3, fn () => static::recordNewViews($ids, $ip));
        } catch (LockTimeoutException) {
            return;
        }
    }

    /**
     * Counts a view of the feed messages the visitor didn't see in the last day.
     *
     * @param int[]  $ids
     * @param string $ip
     *
     * @return void
     */
    protected static function recordNewViews(array $ids, string $ip): void
    {
        $morphClass = (new static)->getMorphClass();
        $seenIDs = View::where('viewable_type', '=', $morphClass)
            ->whereIn('viewable_id', $ids)
            ->where('ip_address', '=', $ip)
            ->where('created_at', '>=', now()->subDay())
            ->pluck('viewable_id');
        $newIDs = static::whereKey($ids)
            ->whereKeyNot($seenIDs)
            ->toBase()
            ->pluck('id');

        if ($newIDs->isEmpty()) {
            return;
        }

        $viewedAt = now();

        DB::transaction(function () use ($newIDs, $morphClass, $ip, $viewedAt) {
            View::insert($newIDs->map(fn (int $id) => [
                'viewable_id' => $id,
                'viewable_type' => $morphClass,
                'ip_address' => $ip,
                'created_at' => $viewedAt,
                'updated_at' => $viewedAt,
            ])->all());

            static::whereKey($newIDs)
                ->toBase()
                ->increment('views_count');
        });
    }

    /**
     * Returns the id of the message that started the conversation.
     *
     * @return int
     */
    public function conversationID(): int
    {
        $feedMessage = $this;

        while ($feedMessage->isReply()) {
            $parentMessage = $feedMessage->relationLoaded('parentMessage')
                ? $feedMessage->parentMessage
                : FeedMessage::select(['id', 'parent_feed_message_id', 'is_reply'])->find($feedMessage->parent_feed_message_id);

            if ($parentMessage === null) {
                break;
            }

            $feedMessage = $parentMessage;
        }

        return $feedMessage->id;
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

            $result += static::cachedMentionForClient($type, $mention->recipient_id);
        }

        return $result;
    }

    /**
     * Returns the titles the saved message already mentions as candidates.
     *
     * @return array
     */
    protected function existingMentionCandidates(): array
    {
        if (!$this->exists) {
            return [];
        }

        return $this->mentionModels()
            ->where('recipient_type', '!=', User::class)
            ->get(['recipient_type', 'recipient_id'])
            ->map(fn (Mention $mention) => [
                'type' => MentionableType::fromModelClass($mention->recipient_type)?->key,
                'id' => $mention->recipient_id,
            ])
            ->all();
    }

    /**
     * Returns the titles mentioned in the message for the API.
     *
     * @return array
     */
    public function mentionsForResource(): array
    {
        $result = [];

        foreach ($this->mentionModels as $mention) {
            $type = MentionableType::fromModelClass($mention->recipient_type);

            if ($type === null || $type->is(MentionableType::User)) {
                continue;
            }

            foreach (static::cachedMentionForClient($type, $mention->recipient_id) as $details) {
                $result[] = [
                    'type' => Str::lower($type->key),
                    'id' => (string) $mention->recipient_id,
                    'url' => $details['url'],
                ];
            }
        }

        return $result;
    }

    /**
     * Returns a mentioned title's cached link details keyed by lowercase slug.
     *
     * @param MentionableType $type
     * @param int             $id
     *
     * @return array
     */
    private static function cachedMentionForClient(MentionableType $type, int $id): array
    {
        return Cache::remember(
            implode(':', ['feed:mention', $type->value, $id, app()->getLocale()]),
            now()->addMinutes(10),
            fn () => static::resolveMentionForClient($type, $id)
        );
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
                'url' => $type->url($model),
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
     * Returns the stickers, custom emoji and hashtag icons for the API.
     *
     * @return array
     */
    public function glyphAttributes(): array
    {
        return [
            'glyphs' => collect($this->glyphsForClient())
                ->map(fn (array $glyph, string $token) => ['token' => $token] + $glyph)
                ->values()
                ->all(),
            'hashtagIcons' => collect($this->hashtagIconsForClient())
                ->map(fn (string $url, string $name) => ['name' => $name, 'url' => $url])
                ->values()
                ->all(),
        ];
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
        return $this->audience_user_id === null && $this->plainContent() !== '';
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
        return $query->withinAudienceOf($user)
            ->with(static::lockupEagerLoads($user))
            ->withCount(['replies', 'reShares'])
            ->when($user, fn ($query, $user) => $query->withExists(static::viewerStates($user)));
    }

    /**
     * Loads everything the message's API resource shows.
     *
     * @param Builder   $query
     * @param User|null $user
     * @param int       $parentDepth
     *
     * @return Builder
     */
    public function scopeForResource(Builder $query, ?User $user, int $parentDepth = self::MAX_PARENT_DEPTH): Builder
    {
        return $query->withinAudienceOf($user)->with(array_filter([
            'user' => fn (BelongsTo $belongsTo) => $belongsTo->withProfileEagerLoad($user),
            'reactions' => static::reactionsLoader($user),
            'poll' => fn (HasOne $poll) => $poll->with(FeedPoll::resultEagerLoads($user)),
            'mentionModels',
            'hashtags.media',
            'parentMessage' => $parentDepth > 0 ? fn (HasOne $hasOne) => $hasOne->forResource($user, $parentDepth - 1) : null,
        ]))
            ->withCount('bookmarks')
            ->when($user, function (Builder $query, User $user) {
                $query->withExists(static::viewerStates($user))
                    ->withMax(['simpleReShares as my_reshare_id' => fn ($query) => $query->where('user_id', '=', $user->id)], 'id');
            });
    }

    /**
     * Filters out the messages whose audience doesn't include the given user.
     *
     * @param Builder   $query
     * @param User|null $user
     *
     * @return Builder
     */
    public function scopeWithinAudienceOf(Builder $query, ?User $user): Builder
    {
        $audienceColumn = $query->qualifyColumn('audience_user_id');

        if ($user === null) {
            return $query->whereNull($audienceColumn);
        }

        return $query->where(function (Builder $query) use ($user, $audienceColumn) {
            $query->whereNull($audienceColumn)
                ->orWhere($audienceColumn, '=', $user->id)
                ->orWhere($query->qualifyColumn('user_id'), '=', $user->id)
                ->orWhereIn($audienceColumn, UserFollow::where('user_id', '=', $user->id)
                    ->where('followable_type', '=', $user->getMorphClass())
                    ->select('followable_id'));
        });
    }

    /**
     * Filters out the messages the given user muted.
     *
     * @param Builder   $query
     * @param User|null $user
     * @param bool      $checksParent
     *
     * @return Builder
     */
    public function scopeNotMutedBy(Builder $query, ?User $user, bool $checksParent = true): Builder
    {
        if ($user === null) {
            return $query;
        }

        $pattern = $user->mutedWordsPattern();
        $isMuted = function (Builder $query) use ($user, $pattern) {
            $query->where($query->qualifyColumn('user_id'), '!=', $user->id)
                ->where(function (Builder $query) use ($user, $pattern) {
                    $query->whereIn($query->qualifyColumn('user_id'), UserMute::where('user_id', '=', $user->id)->select('muted_user_id'))
                        ->orWhereIn($query->qualifyColumn('id'), FeedMessageMute::where('user_id', '=', $user->id)->select('feed_message_id'))
                        ->when($pattern !== null, function (Builder $query) use ($pattern) {
                            $query->orWhereRaw("REGEXP_LIKE(COALESCE({$query->qualifyColumn('content')}, ''), ?, 'i')", [$pattern]);
                        });
                });
        };

        return $query->whereNot($isMuted)
            ->when($checksParent, fn (Builder $query) => $query->whereDoesntHave('parentMessage', $isMuted));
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
        $query->withinAudienceOf($user);

        if ($user === null) {
            return $query;
        }

        return $query->whereHas('user', function (Builder $query) use ($user): Builder {
            return $query->visibleTo($user);
        });
    }
}
