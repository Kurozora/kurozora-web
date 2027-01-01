<?php

namespace App\Models;

use App\Enums\MentionableType;
use App\Enums\PostAudience;
use App\Enums\PostReplyPermission;
use App\Enums\ReactionType;
use App\Enums\SpoilerSubjectType;
use App\Jobs\ResolveLinkPreviewJob;
use App\Notifications\NewFeedMessageReply;
use App\Notifications\NewFeedMessageReShare;
use App\Parsers\HashtagParser;
use App\Parsers\MentionParser;
use App\Rules\ValidateGlyphs;
use App\Rules\ValidatePostAttachments;
use App\Support\ClientKinds;
use App\Support\GlyphCatalog;
use App\Support\PollRelease;
use App\Support\PostCard;
use App\Support\SpoilerSubjects;
use App\Traits\Model\Bookmarkable;
use App\Traits\Model\HasViews;
use App\Traits\Model\HidesMutedContent;
use App\Traits\Model\Muteable;
use App\Traits\Model\Reactable;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Scout\Searchable;
use Markdown;

class Post extends KModel
{
    use Bookmarkable,
        HasFactory,
        HasViews,
        HidesMutedContent,
        Muteable,
        Reactable,
        Searchable;

    // Table name
    const string TABLE_NAME = 'posts';
    protected $table = self::TABLE_NAME;

    // Text limit on body
    const int MAX_CONTENT_LENGTH = 280;
    const int MAX_CONTENT_LENGTH_PRO = 500;
    const int MAX_CONTENT_LENGTH_PLUS = 1000;

    // Number of images shown below the text
    const int MAX_IMAGE_COUNT = 20;

    // Pattern of a line that is a link to an image
    const string IMAGE_LINE_PATTERN = '/^\h*https?:\/\/\S+\.(?:gif|png|jpe?g|webp)(?:\?\S*)?\h*$/im';

    // Number of posts loaded above a repost of a quote of a quote
    const int MAX_PARENT_DEPTH = 3;

    // Number of posts that can be posted at once
    const int MAX_THREAD_LENGTH = 25;

    // Kinds and orders of the posts on a profile
    const array PROFILE_FILTERS = ['all', 'posts', 'replies', 'highlights', 'reposts'];
    const array PROFILE_SORTS = ['recent', 'popular'];

    // Orders of the replies to a post
    const array REPLY_SORTS = ['recent', 'relevant', 'likes'];

    /**
     * Whether the thread goes on after the loaded posts.
     *
     * @var bool $hasMoreThreadPosts
     */
    public bool $hasMoreThreadPosts = false;

    /**
     * The client-supplied mention candidates for the pending save.
     *
     * @var array|null
     */
    public ?array $mentionCandidates = null;

    /**
     * The titles on the library card of the post.
     *
     * @var Collection|null
     */
    public ?Collection $cardTitles = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'card' => 'array',
            'highlighted_at' => 'datetime',
            'is_nsfw' => 'bool',
            'is_pinned' => 'bool',
            'is_reply' => 'bool',
            'is_repost' => 'bool',
            'is_spoiler' => 'bool',
            'reply_permission' => PostReplyPermission::class,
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

        static::saving(function (Post $post) {
            // Pre-populate id, otherwise MentionParser can't
            // associate the Post model to a mentioned
            // model. We could of course move the parsing logic
            // to the `saved` static method, but then the parsed
            // content won't be available by the time we use the
            // created model. Also, one less query this way.
            if (empty($post->id)) {
                // Waits for a thread that is being posted.
                $id = Post::orderByDesc('id')->lockForUpdate()->value('id');
                $post->id = (int)$id + 1;
            }

            // Strip HTML tags
            $post->content = strip_tags(trim($post->content));

            // Parse mentions
            $parser = new MentionParser($post, [
                ...$post->existingMentionCandidates(),
                ...($post->mentionCandidates ?? []),
            ]);
            $post->content_markdown = $parser->parse($post->content);

            // Render markdown
            $post->content_html = trim(Markdown::parse(nl2br($post->content_markdown)));

            // Keep the last non-image link for unfurling.
            $post->last_link = $post->lastLinkFrom(static::maskSpoilers($post->content));
        });

        static::saved(function (Post $post) {
            // Parse hashtags after the insert.
            (new HashtagParser($post))->parse($post->content);

            if ($post->last_link !== null && $post->room_public_id === null) {
                ResolveLinkPreviewJob::dispatch($post->last_link)->afterCommit();
            }
        });
    }

    /**
     * Creates a post and the posts that follow it in its thread.
     *
     * @param User    $user
     * @param array   $attributes
     * @param array[] $followUps
     *
     * @return Post[]
     * @throws AuthorizationException
     */
    public static function createThread(User $user, array $attributes, array $followUps): array
    {
        if ($followUps === []) {
            return [static::createFor($user, $attributes)];
        }

        // Form bodies can list the numbered posts out of order.
        ksort($followUps);

        return DB::transaction(function () use ($user, $attributes, $followUps) {
            $posts = static::withoutSyncingToSearch(function () use ($user, $attributes, $followUps) {
                $posts = [static::createFor($user, $attributes)];

                foreach (array_values($followUps) as $followUp) {
                    $posts[] = static::createFor($user, [
                        ...Arr::only($followUp, ['content', 'is_nsfw', 'is_spoiler', 'mentions', 'poll', 'card', 'board', 'recap']),
                        ...Arr::only($attributes, ['spoiler']),
                        'parent_id' => end($posts)->id,
                        'is_reply' => true,
                    ]);
                }

                return $posts;
            });

            DB::afterCommit(fn () => (new Collection($posts))
                ->filter(fn (Post $post) => $post->shouldBeSearchable())
                ->searchable());

            return $posts;
        });
    }

    /**
     * Creates a post for the given user.
     *
     * @param User  $user
     * @param array $attributes
     *
     * @return Post
     * @throws AuthorizationException
     */
    public static function createFor(User $user, array $attributes): Post
    {
        $parentID = $attributes['parent_id'] ?? null;
        $content = $attributes['content'] ?? null;
        $isReply = (bool) ($attributes['is_reply'] ?? false);
        $isRepost = (bool) ($attributes['is_repost'] ?? false);
        $isSimpleRepost = $isRepost && trim((string) $content) === '';
        $parentPost = null;

        if ($parentID !== null && ($isReply || $isRepost)) {
            $parentPost = Post::with('user')->find($parentID);

            if ($parentPost !== null) {
                static::authorizeResponse($user, $parentPost, $isReply);
            }
        }

        if ($isSimpleRepost && $parentPost !== null) {
            $alreadyReposted = $parentPost->simpleReposts()
                ->where('user_id', '=', $user->id)
                ->exists();

            if ($alreadyReposted) {
                throw new AuthorizationException(__('You are not allowed to repost a post more than once.'));
            }
        }

        $post = $user->posts()->make([
            'parent_post_id' => $parentID,
            'content' => $isSimpleRepost ? '' : $content,
            'is_nsfw' => (bool) ($attributes['is_nsfw'] ?? false),
            'is_pinned' => false,
            'is_reply' => $isReply,
            'is_repost' => $isRepost,
            'is_spoiler' => (bool) ($attributes['is_spoiler'] ?? false),
            ...static::accessAttributes($user, $attributes, $isReply ? $parentPost : null, $isSimpleRepost),
            ...($isSimpleRepost ? [] : static::spoilerAttributes($attributes['spoiler'] ?? null)),
            ...($isRepost ? [] : PostCard::attributesFor($user, $attributes['card'] ?? null)),
        ]);
        $post->mentionCandidates = $attributes['mentions'] ?? [];
        $post->save();

        if (!empty($attributes['poll']) && !$isRepost) {
            $post->attachPoll($attributes['poll']);
        }

        if (!$isRepost) {
            PostBoard::makeFrom($attributes['board'] ?? null)?->attachTo($post);
            PostRecap::makeFrom($attributes['recap'] ?? null)?->attachTo($post);
        }

        if ($parentPost !== null && $parentPost->user->id !== $user->id) {
            if ($isReply) {
                $parentPost->user->notify((new NewFeedMessageReply($post))->afterCommit());
            } else if ($isRepost) {
                $parentPost->user->notify((new NewFeedMessageReShare($post))->afterCommit());
            }
        }

        return $post;
    }

    /**
     * Checks whether the user can reply to, repost or quote the given post.
     *
     * @param User $user
     * @param Post $parentPost
     * @param bool $isReply
     *
     * @return void
     * @throws AuthorizationException
     */
    private static function authorizeResponse(User $user, Post $parentPost, bool $isReply): void
    {
        if (!$user->canInteractWith($parentPost->user) || !$parentPost->isVisibleTo($user)) {
            throw new AuthorizationException(__('You are not allowed to engage with this user.'));
        }

        if ($isReply && !$parentPost->canBeRepliedToBy($user)) {
            throw new AuthorizationException(__('The author limited who can reply to this post.'));
        }

        if (!$isReply && !$parentPost->canBeReposted()) {
            throw new AuthorizationException(__('Posts for followers can’t be reposted.'));
        }
    }

    /**
     * Returns who can see and reply to a new post.
     *
     * @param User      $user
     * @param array     $attributes
     * @param Post|null $repliedPost
     * @param bool      $isSimpleRepost
     *
     * @return array
     */
    private static function accessAttributes(User $user, array $attributes, ?Post $repliedPost, bool $isSimpleRepost): array
    {
        if ($repliedPost !== null) {
            return [
                'root_post_id' => $repliedPost->conversationID(),
                'audience_user_id' => $repliedPost->audience_user_id,
                'reply_permission' => $repliedPost->reply_permission,
            ];
        }

        $isForFollowers = !$isSimpleRepost
            && (int) ($attributes['audience'] ?? PostAudience::Everyone) === PostAudience::Followers;

        return [
            'audience_user_id' => $isForFollowers ? $user->id : null,
            'reply_permission' => $isSimpleRepost
                ? PostReplyPermission::Everyone
                : (int) ($attributes['reply_permission'] ?? PostReplyPermission::Everyone),
        ];
    }

    /**
     * Returns the columns of what the post spoils.
     *
     * @param array|null $spoiler
     *
     * @return array
     */
    public static function spoilerAttributes(?array $spoiler): array
    {
        $subject = SpoilerSubjects::find($spoiler);

        if ($subject === null) {
            return [];
        }

        return [
            'is_spoiler' => true,
            'spoiler_type' => $subject->getMorphClass(),
            'spoiler_id' => $subject->getKey(),
        ];
    }

    /**
     * Returns the validation rules of what a post spoils.
     *
     * @return array
     */
    public static function spoilerRules(): array
    {
        return [
            'spoiler' => ['bail', 'sometimes', 'nullable', 'array'],
            'spoiler.type' => ['bail', 'required_with:spoiler', 'string', Rule::in(SpoilerSubjectType::getValues())],
            'spoiler.id' => ['bail', 'required_with:spoiler', 'string', 'max:32'],
        ];
    }

    /**
     * Returns the validation rules of who can see and reply to a new post.
     *
     * @return array
     */
    public static function accessRules(): array
    {
        return [
            'audience' => ['bail', 'sometimes', 'nullable', 'integer', Rule::in(PostAudience::getValues())],
            'reply_permission' => ['bail', 'sometimes', 'nullable', 'integer', Rule::in(PostReplyPermission::getValues())],
        ];
    }

    /**
     * Returns who can see the post.
     *
     * @return PostAudience
     */
    public function audience(): PostAudience
    {
        return $this->audience_user_id === null
            ? PostAudience::Everyone()
            : PostAudience::Followers();
    }

    /**
     * Whether the given user is part of the post's audience.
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
     * Whether the post hides its spoilers from the given user.
     *
     * @param User|null $user
     *
     * @return bool
     */
    public function hidesSpoilersFrom(?User $user): bool
    {
        if (!$this->is_spoiler) {
            return false;
        }

        if ($this->spoiler === null) {
            return true;
        }

        $isAuthor = $user !== null && (int) $this->user_id === $user->id;

        return !$isAuthor && !SpoilerSubjects::isPast($this->spoiler);
    }

    /**
     * Returns the warning shown over content the user may not want to see.
     *
     * @param User|null $user
     *
     * @return string|null
     */
    public function contentWarningFor(?User $user): ?string
    {
        $hidesSpoilers = $this->hidesSpoilersFrom($user);
        $subject = $hidesSpoilers && $this->spoiler !== null ? SpoilerSubjects::label($this->spoiler) : null;

        return match (true) {
            $this->is_nsfw && $subject !== null => __('NSFW and spoilers for :x', ['x' => $subject]),
            $subject !== null => __('Spoilers for :x', ['x' => $subject]),
            $this->is_nsfw && $hidesSpoilers => __('NSFW and spoilers'),
            $hidesSpoilers => __('Spoilers'),
            $this->is_nsfw => __('NSFW'),
            default => null,
        };
    }

    /**
     * Returns the post's text without the spoilers it hides from the given user.
     *
     * @param User|null $user
     *
     * @return string
     */
    public function contentWithoutSpoilersFor(?User $user): string
    {
        return match (true) {
            !$this->hidesSpoilersFrom($user) => $this->maskedContent(),
            $this->spoiler !== null => __('Spoilers for :x', ['x' => SpoilerSubjects::label($this->spoiler)]),
            default => __('This post contains spoilers.'),
        };
    }

    /**
     * Returns the post's text with its marked words masked.
     *
     * @return string
     */
    public function maskedContent(): string
    {
        return static::maskSpoilers($this->contentWithNamedRoom());
    }

    /**
     * Returns the text with blocks in place of the words marked as spoilers.
     *
     * @param string $text
     *
     * @return string
     */
    public static function maskSpoilers(string $text): string
    {
        return preg_replace('/\|\|.+?\|\|/u', '█████', $text) ?? $text;
    }

    /**
     * Returns the post's text with words in place of its sticker and room link.
     *
     * @return string
     */
    protected function contentWithNamedRoom(): string
    {
        $content = preg_replace(GlyphCatalog::LARGE_STICKER_PATTERN, __('Sticker'), (string) $this->content);
        [$text, $roomID] = Room::splitLink($content);

        return $roomID === null ? $text : ltrim($text . "\n" . __('Watch Together'));
    }

    /**
     * Separates the image links at the end of the text from the rest.
     *
     * @param string $content
     *
     * @return array
     */
    public static function splitImages(string $content): array
    {
        $lines = explode("\n", $content);
        $imageURLs = [];

        while (count($imageURLs) < static::MAX_IMAGE_COUNT && preg_match('/^https?:\/\/\S+\.(?:gif|png|jpe?g|webp)(?:\?\S*)?$/i', trim(end($lines) ?: ''))) {
            array_unshift($imageURLs, trim(array_pop($lines)));
        }

        return [implode("\n", $lines), $imageURLs];
    }

    /**
     * Returns how long ago the post was made, or its date after a week.
     *
     * @return string
     */
    public function shortAge(): string
    {
        if ($this->created_at->isAfter(now()->subWeek())) {
            return $this->created_at->shortAbsoluteDiffForHumans();
        }

        $postedAt = $this->created_at->inUserTimezone();

        return localized_date($postedAt, $postedAt->isCurrentYear() ? 'MMMd' : 'yMMMd');
    }

    /**
     * Returns the text of the notification about the post.
     *
     * @param User $recipient
     *
     * @return string
     */
    public function notificationBody(User $recipient): string
    {
        return $this->load(['spoiler' => SpoilerSubjects::loader($recipient)])
            ->contentWithoutSpoilersFor($recipient);
    }

    /**
     * Returns what the post spoils in API resources.
     *
     * @param User|null $user
     *
     * @return array|null
     */
    public function spoilerForResource(?User $user): ?array
    {
        if (!$this->is_spoiler || $this->spoiler === null || !ClientKinds::canShow($this->spoiler)) {
            return null;
        }

        return [
            'type' => SpoilerSubjectType::fromModel($this->spoiler)->value,
            'id' => SpoilerSubjects::clientID($this->spoiler),
            'title' => SpoilerSubjects::label($this->spoiler),
            'isHidden' => $this->hidesSpoilersFrom($user),
        ];
    }

    /**
     * Whether the post can be reposted and quoted.
     *
     * @return bool
     */
    public function canBeReposted(): bool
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
        if ($user === null || $this->reply_permission->is(PostReplyPermission::Everyone)) {
            return true;
        }

        if ($this->root_post_id === null && (int) $this->user_id === $user->id) {
            return true;
        }

        return $user->canReplyInConversation($this->root_post_id ?? $this->id, $this->reply_permission);
    }

    /**
     * Adds a poll to the post.
     *
     * @param array $poll
     *
     * @return void
     */
    protected function attachPoll(array $poll): void
    {
        $release = PollRelease::find($poll['closes_with'] ?? null);
        $subjects = array_map(static::pollSubject(...), $poll['subjects'] ?? []);

        DB::transaction(function () use ($poll, $release, $subjects) {
            $this->poll()
                ->create($release === null ? ['ends_at' => now()->addMinutes((int) $poll['duration'])] : [
                    'ends_at' => PollRelease::date($release),
                    'closes_with_type' => $release->getMorphClass(),
                    'closes_with_id' => $release->getKey(),
                ])
                ->options()
                ->createMany(collect($poll['options'])->values()->map(fn (string $title, int $position) => [
                    'position' => $position,
                    'title' => Str::squish(strip_tags($title)),
                    ...(isset($subjects[$position]) ? [
                        'subject_type' => $subjects[$position]->getMorphClass(),
                        'subject_id' => $subjects[$position]->getKey(),
                    ] : []),
                ]));

            $this->mentionPollTitles([...$subjects, $release === null ? null : PollRelease::title($release)]);
        });
    }

    /**
     * Returns what an option of a new poll stands for.
     *
     * @param array|null $subject
     *
     * @return Model|null
     */
    public static function pollSubject(?array $subject): ?Model
    {
        $type = $subject === null ? null : MentionableType::fromWireKey($subject['type']);

        return $type === null || $type->is(MentionableType::User)
            ? null
            : $type->model()::with('media')->find($subject['id']);
    }

    /**
     * Mentions the titles among the subjects of the poll.
     *
     * @param array $subjects
     *
     * @return void
     */
    private function mentionPollTitles(array $subjects): void
    {
        foreach ($subjects as $subject) {
            if (!$subject instanceof Anime && !$subject instanceof Manga && !$subject instanceof Game && !$subject instanceof LiveAction) {
                continue;
            }

            Mention::firstOrCreate([
                'model_type' => $this->getMorphClass(),
                'model_id' => $this->getKey(),
                'recipient_type' => $subject->getMorphClass(),
                'recipient_id' => $subject->getKey(),
            ]);
        }
    }

    /**
     * Returns the validation rules of a new post's poll.
     *
     * @param string $prefix
     *
     * @return array
     */
    public static function pollRules(string $prefix = ''): array
    {
        return [
            "{$prefix}poll" => ['bail', 'sometimes', 'nullable', 'array'],
            "{$prefix}poll.options" => ['bail', "required_with:{$prefix}poll", 'array', 'min:' . PostPoll::MIN_OPTIONS, 'max:' . PostPoll::MAX_OPTIONS, static::distinctOptionsRule()],
            "{$prefix}poll.options.*" => ['bail', 'required', 'string', 'max:' . PostPollOption::MAX_LENGTH, 'regex:/^[^<>]*$/'],
            "{$prefix}poll.duration" => ['bail', "required_with:{$prefix}poll", 'integer', 'between:' . PostPoll::MIN_DURATION . ',' . PostPoll::MAX_DURATION],
            ...static::pollSubjectRules($prefix),
            ...PollRelease::rules($prefix),
        ];
    }

    /**
     * Returns the validation rules of what the options of a poll stand for.
     *
     * @param string $prefix
     *
     * @return array
     */
    public static function pollSubjectRules(string $prefix = ''): array
    {
        return [
            "{$prefix}poll.subjects" => ['bail', 'nullable', 'array', 'max:' . PostPoll::MAX_OPTIONS],
            "{$prefix}poll.subjects.*" => ['bail', 'nullable', 'array'],
            "{$prefix}poll.subjects.*.type" => ['bail', "required_with:{$prefix}poll.subjects.*", 'string', Rule::in(['anime', 'manga', 'game', 'liveaction', 'character', 'person', 'studio', 'song'])],
            "{$prefix}poll.subjects.*.id" => ['bail', "required_with:{$prefix}poll.subjects.*", 'integer'],
        ];
    }

    /**
     * Returns the validation rule that keeps the options of a poll different.
     *
     * @return Closure
     */
    private static function distinctOptionsRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $options = array_map(fn (mixed $option) => is_string($option) ? Str::lower(trim($option)) : $option, $value);

            if (count(array_unique($options, SORT_REGULAR)) !== count($options)) {
                $fail(__('Each option needs to be different.'));
            }
        };
    }

    /**
     * Returns the validation rules of the mentioned titles.
     *
     * @param string $prefix
     *
     * @return array
     */
    public static function mentionRules(string $prefix = ''): array
    {
        return [
            "{$prefix}mentions" => ['bail', 'nullable', 'array', 'max:50'],
            "{$prefix}mentions.*.type" => ['bail', 'required', Rule::in(['anime', 'manga', 'game', 'liveaction', 'character', 'person', 'studio', 'song'])],
            "{$prefix}mentions.*.id" => ['bail', 'required', 'integer'],
        ];
    }

    /**
     * Returns the validation rules of the posts that follow a new post in its thread.
     *
     * @return array
     */
    public static function threadRules(): array
    {
        return [
            'thread' => ['bail', 'sometimes', 'nullable', 'array', 'max:' . (self::MAX_THREAD_LENGTH - 1)],
            'thread.*.content' => ['bail', 'required', 'string', static::contentLengthRule(), new ValidatePostAttachments(), new ValidateGlyphs()],
            'thread.*.is_nsfw' => ['bail', 'nullable', 'boolean'],
            'thread.*.is_spoiler' => ['bail', 'nullable', 'boolean'],
            ...static::mentionRules('thread.*.'),
            ...static::pollRules('thread.*.'),
            ...PostCard::rules('thread.*.'),
            ...PostBoard::rules('thread.*.'),
            ...PostRecap::rules('thread.*.'),
        ];
    }

    /**
     * The page on the card of the post.
     *
     * @return MorphTo
     */
    public function cardSubject(): MorphTo
    {
        return $this->morphTo('cardSubject', 'card_type', 'card_id');
    }

    /**
     * The anime, manga, game or episode the post spoils.
     *
     * @return MorphTo
     */
    public function spoiler(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Returns the eager-load tree used by the post lockup template.
     *
     * @param ?User $authUser
     *
     * @return array
     */
    public static function lockupEagerLoads(?User $authUser): array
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
        $pollLoader = fn (HasOne $poll) => $poll->with(PostPoll::resultEagerLoads($authUser));

        $postRelations = array_filter([
            'user' => $userLoader,
            'spoiler' => SpoilerSubjects::loader($authUser),
            'cardSubject' => PostCard::loader($authUser),
            'reactions' => $reactionsLoader,
            'poll' => $pollLoader,
            'board' => PostBoard::loader(),
            'recap',
            'linkPreview',
            'room' => fn (BelongsTo $room) => $room->with(Room::eagerLoads()),
            'mentionModels',
            'hashtags.media',
        ]);
        $parentLoader = fn (array $relations) => fn (HasOne $parentPost) => $parentPost
            ->withinAudienceOf($authUser)
            ->with($relations)
            ->when($authUser, fn ($query, $user) => $query->withExists(static::viewerStates($user)));

        $quotedPostRelations = array_filter(['user.media', 'spoiler' => SpoilerSubjects::loader($authUser)]);
        $answeredPostRelations = [...$postRelations, 'parentPost' => $parentLoader($quotedPostRelations)];

        return [
            ...$postRelations,
            'parentPost' => $parentLoader([...$postRelations, 'parentPost' => $parentLoader($answeredPostRelations)]),
        ];
    }

    /**
     * Returns the existence checks of what the given user did with a post.
     *
     * @param User $user
     *
     * @return array
     */
    public static function viewerStates(User $user): array
    {
        return [
            'simpleReposts as isReposted' => fn ($query) => $query->where('user_id', '=', $user->id),
            'bookmarks as isBookmarked' => fn ($query) => $query->where('user_id', '=', $user->id),
        ];
    }

    /**
     * Returns the reaction type to counter column map for the post.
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
     * Returns the column tracking the post's combined reaction count.
     *
     * @return string|null
     */
    public static function totalReactionCountColumn(): ?string
    {
        return 'reactions_count';
    }

    /**
     * Returns the allowed max content length of a post.
     *
     * @return int
     */
    public static function maxContentLength(): int
    {
        return auth()->user()?->is_subscribed
            ? Post::MAX_CONTENT_LENGTH_PLUS
            : (auth()->user()?->is_pro ? Post::MAX_CONTENT_LENGTH_PRO : Post::MAX_CONTENT_LENGTH);
    }

    /**
     * Returns the number of characters in the given content, without its sticker, image and room links.
     *
     * @param string $content
     *
     * @return int
     */
    static function contentLength(string $content): int
    {
        [$text] = Room::splitLink($content);
        $text = preg_replace(self::IMAGE_LINE_PATTERN, '', $text, self::MAX_IMAGE_COUNT);
        $text = preg_replace(GlyphCatalog::LARGE_STICKER_PATTERN, '', $text, 1);

        return mb_strlen(trim((string) $text));
    }

    /**
     * Returns whether the given content has lines that are links to images.
     *
     * @param string $content
     *
     * @return bool
     */
    public static function contentHasImages(string $content): bool
    {
        return preg_match(self::IMAGE_LINE_PATTERN, $content) === 1;
    }

    /**
     * Returns the validation rule that limits the length of a post's content.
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
     * Returns whether the post is a reply.
     *
     * @return bool
     */
    public function isReply(): bool
    {
        return $this->parent_post_id !== null && $this->is_reply;
    }

    /**
     * Returns whether the post answers or quotes a deleted post.
     *
     * @return bool
     */
    public function isParentDeleted(): bool
    {
        return $this->parent_post_id === null && ($this->is_reply || $this->is_repost);
    }

    /**
     * Returns the user that posted the post.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Returns the parent post to which the current post belongs.
     *
     * @return HasOne
     */
    public function parentPost(): HasOne
    {
        return $this->hasOne(Post::class, 'id', 'parent_post_id');
    }

    /**
     * Returns all the posts that reply to this one.
     *
     * @return HasMany
     */
    public function replies(): HasMany
    {
        return $this->hasMany(Post::class, 'parent_post_id')
            ->where('is_reply', '=', true);
    }

    /**
     * Returns the parent post that this one reposted.
     *
     * @return HasMany
     */
    public function reposts(): HasMany
    {
        return $this->hasMany(Post::class, 'parent_post_id')
            ->where('is_repost', '=', true);
    }

    /**
     * Returns the simple reposts of this post.
     *
     * @return HasMany
     */
    public function simpleReposts(): HasMany
    {
        return $this->hasMany(Post::class, 'parent_post_id')
            ->where('is_repost', '=', true)
            ->where(function ($query) {
                $query->whereNull('content')
                    ->orWhere('content', '=', '');
            });
    }

    /**
     * Returns the quote reposts of this post.
     *
     * @return HasMany
     */
    public function quoteReposts(): HasMany
    {
        return $this->hasMany(Post::class, 'parent_post_id')
            ->where('is_repost', '=', true)
            ->whereNotNull('content')
            ->where('content', '!=', '');
    }

    /**
     * The uses of hashtags in the post.
     *
     * @return MorphMany
     */
    public function hashtaggables(): MorphMany
    {
        return $this->morphMany(Hashtaggable::class, 'hashtaggable');
    }

    /**
     * Returns the 3x3 or tier list of the post.
     *
     * @return HasOne
     */
    public function board(): HasOne
    {
        return $this->hasOne(PostBoard::class)
            ->chaperone('post');
    }

    /**
     * Returns the Re:CAP of the post.
     *
     * @return HasOne
     */
    public function recap(): HasOne
    {
        return $this->hasOne(PostRecap::class)
            ->chaperone('post');
    }

    /**
     * Returns the poll of the post.
     *
     * @return HasOne
     */
    public function poll(): HasOne
    {
        return $this->hasOne(PostPoll::class)
            ->chaperone('post');
    }

    /**
     * Counts one view a day of each given post for the visitor.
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
            Cache::lock('post-views:' . $ip, 10)->block(3, fn () => static::recordNewViews($ids, $ip));
        } catch (LockTimeoutException) {
            return;
        }
    }

    /**
     * Counts a view of the posts the visitor didn't see in the last day.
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
     * Returns the id of the post that started the conversation.
     *
     * @return int
     */
    public function conversationID(): int
    {
        $post = $this;

        while ($post->isReply()) {
            $parentPost = $post->relationLoaded('parentPost')
                ? $post->parentPost
                : Post::select(['id', 'parent_post_id', 'root_post_id', 'is_reply'])->find($post->parent_post_id);

            if ($parentPost === null) {
                break;
            }

            $post = $parentPost;
        }

        return (int) ($post->root_post_id ?? $post->id);
    }

    /**
     * Returns the link preview the current post has.
     *
     * @return HasOne
     */
    public function linkPreview(): HasOne
    {
        return $this->hasOne(LinkPreview::class, 'url', 'last_link');
    }

    /**
     * Returns the room the post links to.
     *
     * @return BelongsTo
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_public_id', 'public_id');
    }

    /**
     * Returns the public ID of the room the post links to.
     *
     * @return string|null
     */
    public function getRoomPublicIdAttribute(): ?string
    {
        return Room::publicIDFromLink($this->last_link);
    }

    /**
     * The mentions in the post.
     *
     * @return MorphMany
     */
    public function mentionModels(): MorphMany
    {
        return $this->morphMany(Mention::class, 'model');
    }

    /**
     * The hashtags in the post.
     *
     * @return MorphToMany
     */
    public function hashtags(): MorphToMany
    {
        return $this->morphToMany(Hashtag::class, 'hashtaggable', Hashtaggable::TABLE_NAME)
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
     * Returns the titles the saved post already mentions as candidates.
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
     * Returns the titles mentioned in the post for the API.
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
            MentionableType::Anime, MentionableType::Manga, MentionableType::Game, MentionableType::LiveAction, MentionableType::Song, MentionableType::Character => ['translation'],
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
     * Returns the post's hashtag icon URLs keyed by lowercase name.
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
     * Returns the post's referenced stickers and custom emoji for client-side rendering.
     *
     * @return array
     */
    public function glyphsForClient(): array
    {
        return GlyphCatalog::usedIn($this->content);
    }

    /**
     * Returns the stickers, custom emoji and hashtag icons for the API.
     *
     * @return array
     */
    public function glyphAttributes(): array
    {
        return [
            'glyphs' => GlyphCatalog::attributesFor($this->content),
            'hashtagIcons' => collect($this->hashtagIconsForClient())
                ->map(fn (string $url, string $name) => ['name' => $name, 'url' => $url])
                ->values()
                ->all(),
        ];
    }

    /**
     * Returns the post's text without formatting, images and stickers.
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
     * Whether the post has text to search.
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
     * Loads everything the post lockup shows.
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
            ->withCount(['replies', 'reposts'])
            ->when($user, fn ($query, $user) => $query->withExists(static::viewerStates($user)));
    }

    /**
     * Loads everything the post's API resource shows.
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
            'spoiler' => SpoilerSubjects::loader($user),
            'cardSubject' => PostCard::loader($user),
            'reactions' => static::reactionsLoader($user),
            'poll' => fn (HasOne $poll) => $poll->with(PostPoll::resultEagerLoads($user)),
            'board' => PostBoard::loader(),
            'recap',
            'linkPreview',
            'room' => fn (BelongsTo $room) => $room->with(Room::eagerLoads()),
            'mentionModels',
            'hashtags.media',
            'parentPost' => $parentDepth > 0 ? fn (HasOne $hasOne) => $hasOne->forResource($user, $parentDepth - 1) : null,
        ]))
            ->withCount('bookmarks')
            ->when($user, function (Builder $query, User $user) {
                $query->withExists(static::viewerStates($user))
                    ->withMax(['simpleReposts as my_repost_id' => fn ($query) => $query->where('user_id', '=', $user->id)], 'id');
            });
    }

    /**
     * Filters out the posts whose audience doesn't include the given user.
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
     * Filters out the posts the given user muted or marked as spam.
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

        $isMuted = $this->mutedCondition($user);

        return $query->whereNot($isMuted)
            ->when($checksParent, fn (Builder $query) => $query->whereDoesntHave('parentPost', $isMuted));
    }

    /**
     * Filters out the posts that are replies.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeNoReplies(Builder $query): Builder
    {
        return $query->where('is_reply', '=', false);
    }

    /**
     * Filters out the posts that are shown below another post of the same thread.
     *
     * @param Builder $query
     *
     * @return Builder
     */
    public function scopeNotContinuingThread(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->where($query->qualifyColumn('is_reply'), '=', false)
                ->orWhereNotExists(fn ($parent) => $parent->from(self::TABLE_NAME, 'thread_parent')
                    ->whereColumn('thread_parent.id', '=', $query->qualifyColumn('parent_post_id'))
                    ->whereColumn('thread_parent.user_id', '=', $query->qualifyColumn('user_id')))
                ->orWhereExists(fn ($sibling) => $sibling->from(self::TABLE_NAME, 'thread_sibling')
                    ->whereColumn('thread_sibling.parent_post_id', '=', $query->qualifyColumn('parent_post_id'))
                    ->whereColumn('thread_sibling.user_id', '=', $query->qualifyColumn('user_id'))
                    ->where('thread_sibling.is_reply', '=', true)
                    ->whereColumn('thread_sibling.id', '<', $query->qualifyColumn('id')));
        });
    }

    /**
     * Filters out the posts that are not replies.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeRepliesOnly(Builder $query): Builder
    {
        return $query->where('is_reply', '=', true);
    }

    /**
     * Filters out the posts that aren't reposts without a text of their own.
     *
     * @param Builder $query
     *
     * @return Builder
     */
    public function scopeSimpleRepostsOnly(Builder $query): Builder
    {
        return $query->where('is_repost', '=', true)
            ->where(function (Builder $query) {
                $query->whereNull('content')
                    ->orWhere('content', '=', '');
            });
    }

    /**
     * Limits the posts to those their author highlighted.
     *
     * @param Builder $query
     *
     * @return Builder
     */
    public function scopeHighlighted(Builder $query): Builder
    {
        return $query->whereNotNull($query->qualifyColumn('highlighted_at'));
    }

    /**
     * Limits and orders the posts the way a tab of a profile shows them.
     *
     * @param Builder $query
     * @param string  $filter
     * @param string  $sort
     *
     * @return Builder
     */
    public function scopeForProfile(Builder $query, string $filter, string $sort): Builder
    {
        if ($filter === 'highlights') {
            return $query->highlighted()
                ->orderByDesc('highlighted_at')
                ->orderByDesc('id');
        }

        match ($filter) {
            'posts' => $query->noReplies()->whereNot(fn (Builder $query) => $query->simpleRepostsOnly()),
            'replies' => $query->repliesOnly(),
            'reposts' => $query->simpleRepostsOnly(),
            default => $query,
        };

        $query->notContinuingThread();

        return match ($sort) {
            'popular' => $query->orderByDesc('hearts_count')
                ->orderByDesc('id'),
            default => $query->orderByDesc('is_pinned')
                ->orderByDesc('created_at'),
        };
    }

    /**
     * Limits the posts to those written by the given user and the users they follow.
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
     * Filters out posts whose author is mutually invisible to the given user.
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

    /**
     * Filters the posts the given user can see about a title or episode.
     *
     * @param Builder   $query
     * @param Model     $subject
     * @param User|null $user
     *
     * @return Builder
     */
    public function scopeSpoiling(Builder $query, Model $subject, ?User $user): Builder
    {
        return $query->whereMorphedTo('spoiler', $subject)
            ->visibleTo($user)
            ->notMutedBy($user)
            ->notContinuingThread();
    }
}
