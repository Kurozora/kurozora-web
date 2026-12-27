<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;

class FeedPoll extends KModel
{
    // Table name
    const string TABLE_NAME = 'feed_polls';
    protected $table = self::TABLE_NAME;

    /**
     * The fewest options a poll has.
     */
    const int MIN_OPTIONS = 2;

    /**
     * The most options a poll has.
     */
    const int MAX_OPTIONS = 4;

    /**
     * The minutes a poll can stay open.
     */
    const array DURATIONS = [60, 360, 720, 1440, 4320, 10080];

    /**
     * The minutes a poll stays open by default.
     */
    const int DEFAULT_DURATION = 1440;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'ends_at' => 'datetime',
        ];
    }

    /**
     * The message the poll belongs to.
     *
     * @return BelongsTo
     */
    public function feedMessage(): BelongsTo
    {
        return $this->belongsTo(FeedMessage::class);
    }

    /**
     * The options of the poll in the author's order.
     *
     * @return HasMany
     */
    public function options(): HasMany
    {
        return $this->hasMany(FeedPollOption::class)
            ->orderBy('position');
    }

    /**
     * The votes in the poll.
     *
     * @return HasMany
     */
    public function votes(): HasMany
    {
        return $this->hasMany(FeedPollVote::class);
    }

    /**
     * Returns the eager loads of the results the given user sees.
     *
     * @param User|null $user
     *
     * @return array
     */
    public static function resultEagerLoads(?User $user): array
    {
        return [
            'options' => fn (HasMany $options) => $options->withCount('votes'),
            'votes' => fn (HasMany $votes) => $votes->where('user_id', '=', $user?->id),
        ];
    }

    /**
     * Whether the poll no longer takes votes.
     *
     * @return bool
     */
    public function hasEnded(): bool
    {
        return $this->ends_at->isPast();
    }

    /**
     * Records the user's vote unless they voted before or the poll has ended.
     *
     * @param User $user
     * @param int  $optionID
     *
     * @return bool
     */
    public function vote(User $user, int $optionID): bool
    {
        if ($this->hasEnded() || !$this->options()->whereKey($optionID)->exists()) {
            return false;
        }

        try {
            $this->votes()->create([
                'feed_poll_option_id' => $optionID,
                'user_id' => $user->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        return true;
    }

    /**
     * Returns the poll with the results the given user may see.
     *
     * @param User|null $user
     *
     * @return array
     */
    public function resultsFor(?User $user): array
    {
        $votedOptionID = $this->votes->first()?->feed_poll_option_id;
        $isAuthor = $user !== null && $this->feedMessage->user_id === $user->id;
        $showsResults = $votedOptionID !== null || $isAuthor || $this->hasEnded();

        return [
            'options' => $this->options->map(fn (FeedPollOption $option) => [
                'id' => (string) $option->id,
                'title' => $option->title,
                'voteCount' => $showsResults ? (int) $option->votes_count : null,
            ])->all(),
            'voteCount' => (int) $this->options->sum('votes_count'),
            'votedOptionID' => $votedOptionID === null ? null : (string) $votedOptionID,
            'showsResults' => $showsResults,
            'endsAt' => $this->ends_at->timestamp,
        ];
    }
}
