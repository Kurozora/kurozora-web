<?php

namespace App\Models;

use App\Enums\FeedMessageAudience;
use App\Enums\FeedMessageReplyPermission;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FeedMessageDraft extends KModel
{
    // Table name
    const string TABLE_NAME = 'feed_message_drafts';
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
            'audience' => FeedMessageAudience::class,
            'reply_permission' => FeedMessageReplyPermission::class,
            'is_nsfw' => 'bool',
            'is_reply' => 'bool',
            'is_reshare' => 'bool',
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
     * The message the draft replies to or quotes.
     *
     * @return BelongsTo
     */
    public function parentMessage(): BelongsTo
    {
        return $this->belongsTo(FeedMessage::class, 'parent_feed_message_id');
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
            'content' => ['bail', $isScheduled ? 'required' : 'nullable', 'string', FeedMessage::contentLengthRule()],
            'parent_id' => ['bail', 'nullable', 'integer', 'required_if_accepted:is_reply', 'required_if_accepted:is_reshare', 'exists:' . FeedMessage::TABLE_NAME . ',id'],
            'is_nsfw' => ['bail', 'nullable', 'boolean'],
            'is_reply' => ['bail', 'nullable', 'boolean'],
            'is_reshare' => ['bail', 'nullable', 'boolean'],
            'is_spoiler' => ['bail', 'nullable', 'boolean'],
            'mentions' => ['bail', 'nullable', 'array', 'max:50'],
            'mentions.*.type' => ['bail', 'required', Rule::in(['anime', 'manga', 'game', 'character', 'person', 'studio', 'song'])],
            'mentions.*.id' => ['bail', 'required', 'integer'],
            'scheduled_at' => ['bail', 'nullable', 'integer', static::scheduleRule()],
            ...FeedMessage::accessRules(),
            ...($isScheduled ? FeedMessage::pollRules() : static::unfinishedPollRules()),
        ];
    }

    /**
     * Returns the validation rules of a poll that isn't finished yet.
     *
     * @return array
     */
    private static function unfinishedPollRules(): array
    {
        return [
            'poll' => ['bail', 'nullable', 'array'],
            'poll.options' => ['bail', 'required_with:poll', 'array', 'max:' . FeedPoll::MAX_OPTIONS],
            'poll.options.*' => ['bail', 'nullable', 'string', 'max:' . FeedPollOption::MAX_LENGTH],
            'poll.duration' => ['bail', 'required_with:poll', 'integer', Rule::in(FeedPoll::DURATIONS)],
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
     * @param User                  $user
     * @param array                 $attributes
     * @param FeedMessageDraft|null $draft
     *
     * @return FeedMessageDraft|null
     */
    public static function keep(User $user, array $attributes, ?FeedMessageDraft $draft = null): ?FeedMessageDraft
    {
        if ($draft === null && $user->feedMessageDrafts()->count() >= self::MAX_DRAFTS_PER_USER) {
            return null;
        }

        $parentID = $attributes['parent_id'] ?? null;
        $scheduledAt = $attributes['scheduled_at'] ?? null;

        $draft ??= $user->feedMessageDrafts()->make();
        $draft->fill([
            'parent_feed_message_id' => $parentID,
            'content' => $attributes['content'] ?? null,
            'mentions' => ($attributes['mentions'] ?? null) ?: null,
            'poll' => ($attributes['poll'] ?? null) ?: null,
            'audience' => (int) ($attributes['audience'] ?? FeedMessageAudience::Everyone),
            'reply_permission' => (int) ($attributes['reply_permission'] ?? FeedMessageReplyPermission::Everyone),
            'is_nsfw' => (bool) ($attributes['is_nsfw'] ?? false),
            'is_reply' => $parentID !== null && ($attributes['is_reply'] ?? false),
            'is_reshare' => $parentID !== null && ($attributes['is_reshare'] ?? false),
            'is_spoiler' => (bool) ($attributes['is_spoiler'] ?? false),
            'scheduled_at' => $scheduledAt === null ? null : now()->setTimestamp((int) $scheduledAt),
        ]);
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
     * Creates the post from the draft.
     *
     * @return FeedMessage
     * @throws AuthorizationException
     */
    private function post(): FeedMessage
    {
        $isResponse = $this->is_reply || $this->is_reshare;

        if ($this->user->isTimedOut() || ($isResponse && $this->parent_feed_message_id === null)) {
            throw new AuthorizationException();
        }

        return FeedMessage::createFor($this->user, [
            'parent_id' => $this->parent_feed_message_id,
            'content' => $this->content,
            'is_nsfw' => $this->is_nsfw,
            'is_reply' => $this->is_reply,
            'is_reshare' => $this->is_reshare,
            'is_spoiler' => $this->is_spoiler,
            'mentions' => $this->mentions ?? [],
            'poll' => $this->poll,
            'audience' => $this->audience->value,
            'reply_permission' => $this->reply_permission->value,
        ]);
    }
}
