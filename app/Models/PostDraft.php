<?php

namespace App\Models;

use App\Enums\PostAudience;
use App\Enums\PostReplyPermission;
use App\Rules\ValidateGlyphs;
use App\Rules\ValidatePostAttachments;
use App\Support\PollRelease;
use App\Support\PostCard;
use App\Support\SpoilerSubjects;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class PostDraft extends KModel
{
    // Table name
    const string TABLE_NAME = 'post_drafts';
    protected $table = self::TABLE_NAME;

    /**
     * The most drafts and scheduled posts a user keeps.
     *
     * @var int
     */
    const int MAX_DRAFTS_PER_USER = 100;

    /**
     * The months a post can be scheduled ahead.
     *
     * @var int
     */
    const int MAX_MONTHS_AHEAD = 18;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'mentions' => 'array',
            'poll' => 'array',
            'card' => 'array',
            'board' => 'array',
            'recap' => 'array',
            'spoiler' => 'array',
            'thread' => 'array',
            'audience' => PostAudience::class,
            'reply_permission' => PostReplyPermission::class,
            'is_nsfw' => 'bool',
            'is_reply' => 'bool',
            'is_repost' => 'bool',
            'is_spoiler' => 'bool',
            'scheduled_at' => 'datetime',
        ];
    }

    /**
     * The user the draft belongs to.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The post the draft replies to or quotes.
     *
     * @return BelongsTo
     */
    public function parentPost(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'parent_post_id');
    }

    /**
     * Limits the query to scheduled posts or to drafts without a date.
     *
     * @param Builder $query
     * @param bool    $isScheduled
     *
     * @return Builder
     */
    public function scopeScheduled(Builder $query, bool $isScheduled = true): Builder
    {
        return $isScheduled
            ? $query->whereNotNull('scheduled_at')->orderBy('scheduled_at')
            : $query->whereNull('scheduled_at')->orderByDesc('updated_at')->orderByDesc('id');
    }

    /**
     * Returns the validation rules of a draft.
     *
     * @param bool $isScheduled
     *
     * @return array
     */
    public static function rules(bool $isScheduled): array
    {
        return [
            'content' => ['bail', $isScheduled ? 'required' : 'nullable', 'string', Post::contentLengthRule(), ...($isScheduled ? [new ValidatePostAttachments(), new ValidateGlyphs()] : [])],
            'parent_id' => ['bail', 'nullable', 'integer', 'required_if_accepted:is_reply', 'required_if_accepted:is_repost', 'exists:' . Post::TABLE_NAME . ',id'],
            'is_nsfw' => ['bail', 'nullable', 'boolean'],
            'is_reply' => ['bail', 'nullable', 'boolean'],
            'is_repost' => ['bail', 'nullable', 'boolean'],
            'is_spoiler' => ['bail', 'nullable', 'boolean'],
            'scheduled_at' => ['bail', 'nullable', 'integer', static::scheduleRule()],
            ...Post::mentionRules(),
            ...Post::accessRules(),
            ...Post::spoilerRules(),
            ...Post::threadRules(),
            ...PostCard::rules(),
            ...PostBoard::rules('', $isScheduled),
            ...PostRecap::rules(),
            ...($isScheduled ? Post::pollRules() : static::unfinishedRules()),
        ];
    }

    /**
     * Returns the validation rules of polls and threads that aren't finished yet.
     *
     * @return array
     */
    private static function unfinishedRules(): array
    {
        return [
            'thread.*.content' => ['bail', 'nullable', 'string', Post::contentLengthRule()],
            ...static::unfinishedPollRules(),
            ...static::unfinishedPollRules('thread.*.'),
            ...PostBoard::rules('thread.*.', false),
        ];
    }

    /**
     * Returns the validation rules of a poll that isn't finished yet.
     *
     * @param string $prefix
     *
     * @return array
     */
    private static function unfinishedPollRules(string $prefix = ''): array
    {
        return [
            "{$prefix}poll" => ['bail', 'nullable', 'array'],
            "{$prefix}poll.options" => ['bail', "required_with:{$prefix}poll", 'array', 'max:' . PostPoll::MAX_OPTIONS],
            "{$prefix}poll.options.*" => ['bail', 'nullable', 'string', 'max:' . PostPollOption::MAX_LENGTH],
            "{$prefix}poll.duration" => ['bail', "required_with:{$prefix}poll", 'integer', 'between:' . PostPoll::MIN_DURATION . ',' . PostPoll::MAX_DURATION],
            ...Post::pollSubjectRules($prefix),
            ...PollRelease::rules($prefix),
        ];
    }

    /**
     * Returns the posts of the thread that are kept in the draft.
     *
     * @param array $followUps
     *
     * @return array|null
     */
    private static function threadToKeep(array $followUps): ?array
    {
        // Form bodies can list the numbered posts out of order.
        ksort($followUps);

        return array_map(fn (array $followUp) => [
            'content' => $followUp['content'] ?? null,
            'mentions' => ($followUp['mentions'] ?? null) ?: null,
            'poll' => ($followUp['poll'] ?? null) ?: null,
            'card' => PostCard::toKeep($followUp['card'] ?? null),
            'board' => PostBoard::toKeep($followUp['board'] ?? null),
            'recap' => PostRecap::toKeep($followUp['recap'] ?? null),
            'is_nsfw' => (bool) ($followUp['is_nsfw'] ?? false),
            'is_spoiler' => (bool) ($followUp['is_spoiler'] ?? false),
        ], array_values($followUps)) ?: null;
    }

    /**
     * Returns what the draft spoils with its name.
     *
     * @param array|null $spoiler
     *
     * @return array|null
     */
    private static function spoilerToKeep(?array $spoiler): ?array
    {
        $subject = SpoilerSubjects::find($spoiler);

        return $subject === null ? null : [
            'type' => $spoiler['type'],
            'id' => SpoilerSubjects::clientID($subject),
            'title' => SpoilerSubjects::label($subject),
        ];
    }

    /**
     * Returns the validation rule that limits when a post can be scheduled.
     *
     * @return Closure
     */
    private static function scheduleRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if ((int) $value <= now()->timestamp) {
                $fail(__('Choose a time in the future.'));
            } else if ((int) $value > now()->addMonths(self::MAX_MONTHS_AHEAD)->timestamp) {
                $fail(__('Posts can be scheduled up to :x months ahead.', ['x' => self::MAX_MONTHS_AHEAD]));
            }
        };
    }

    /**
     * Keeps a post the user hasn't published yet.
     *
     * @param User           $user
     * @param array          $attributes
     * @param PostDraft|null $draft
     *
     * @return PostDraft|null
     */
    public static function keep(User $user, array $attributes, ?PostDraft $draft = null): ?PostDraft
    {
        if ($draft === null && $user->postDrafts()->count() >= self::MAX_DRAFTS_PER_USER) {
            return null;
        }

        $parentID = $attributes['parent_id'] ?? null;
        $scheduledAt = $attributes['scheduled_at'] ?? null;
        $thread = static::threadToKeep($attributes['thread'] ?? []);

        $draft ??= $user->postDrafts()->make();
        $draft->fill([
            'parent_post_id' => $parentID,
            'content' => $attributes['content'] ?? null,
            'mentions' => ($attributes['mentions'] ?? null) ?: null,
            'poll' => ($attributes['poll'] ?? null) ?: null,
            'audience' => (int) ($attributes['audience'] ?? PostAudience::Everyone),
            'reply_permission' => (int) ($attributes['reply_permission'] ?? PostReplyPermission::Everyone),
            'is_nsfw' => (bool) ($attributes['is_nsfw'] ?? false),
            'is_reply' => $parentID !== null && ($attributes['is_reply'] ?? false),
            'is_repost' => $parentID !== null && ($attributes['is_repost'] ?? false),
            'is_spoiler' => (bool) ($attributes['is_spoiler'] ?? false),
            'scheduled_at' => $scheduledAt === null ? null : now()->setTimestamp((int) $scheduledAt),
        ]);

        if ($thread !== null || $draft->thread !== null) {
            $draft->thread = $thread;
        }

        $card = PostCard::toKeep($attributes['card'] ?? null);

        if ($card !== null || $draft->card !== null) {
            $draft->card = $card;
        }

        $board = PostBoard::toKeep($attributes['board'] ?? null);

        if ($board !== null || $draft->board !== null) {
            $draft->board = $board;
        }

        $recap = PostRecap::toKeep($attributes['recap'] ?? null);

        if ($recap !== null || $draft->recap !== null) {
            $draft->recap = $recap;
        }

        $spoiler = static::spoilerToKeep($attributes['spoiler'] ?? null);

        if ($spoiler !== null || $draft->spoiler !== null) {
            $draft->spoiler = $spoiler;
            $draft->is_spoiler = $draft->is_spoiler || $spoiler !== null;
        }

        $draft->touch();

        return $draft;
    }

    /**
     * Posts the scheduled draft, or turns it back into a draft when it can't be posted.
     *
     * @return bool Whether the draft was posted.
     */
    public function publish(): bool
    {
        return DB::transaction(function () {
            $draft = static::whereKey($this->id)->lockForUpdate()->first();

            if ($draft?->scheduled_at === null || $draft->scheduled_at->isFuture()) {
                return false;
            }

            try {
                $draft->post();
            } catch (AuthorizationException) {
                $draft->update(['scheduled_at' => null]);

                return false;
            }

            $draft->delete();

            return true;
        });
    }

    /**
     * Creates the post or thread from the draft.
     *
     * @return void
     * @throws AuthorizationException
     */
    private function post(): void
    {
        $isResponse = $this->is_reply || $this->is_repost;

        if ($this->user->isTimedOut() || ($isResponse && $this->parent_post_id === null)) {
            throw new AuthorizationException();
        }

        Post::createThread($this->user, [
            'parent_id' => $this->parent_post_id,
            'content' => $this->content,
            'is_nsfw' => $this->is_nsfw,
            'is_reply' => $this->is_reply,
            'is_repost' => $this->is_repost,
            'is_spoiler' => $this->is_spoiler,
            'spoiler' => $this->spoiler,
            'mentions' => $this->mentions ?? [],
            'poll' => $this->poll,
            'card' => $this->card,
            'board' => $this->board,
            'recap' => $this->recap,
            'audience' => $this->audience->value,
            'reply_permission' => $this->reply_permission->value,
        ], $this->thread ?? []);
    }
}
