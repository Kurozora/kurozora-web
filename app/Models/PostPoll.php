<?php

namespace App\Models;

use App\Support\PollContent;
use App\Support\PollRelease;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\UniqueConstraintViolationException;

class PostPoll extends KModel
{
    // Table name
    const string TABLE_NAME = 'post_polls';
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
     * The fewest minutes a poll stays open.
     */
    const int MIN_DURATION = 5;

    /**
     * The most minutes a poll stays open.
     */
    const int MAX_DURATION = 10080;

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
     * The post the poll belongs to.
     *
     * @return BelongsTo
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * The options of the poll in the author's order.
     *
     * @return HasMany
     */
    public function options(): HasMany
    {
        return $this->hasMany(PostPollOption::class)
            ->orderBy('position');
    }

    /**
     * The votes in the poll.
     *
     * @return HasMany
     */
    public function votes(): HasMany
    {
        return $this->hasMany(PostPollVote::class);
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
            'options' => fn (HasMany $options) => $options->with(['subject' => PostPollOption::subjectLoader()])
                ->withCount('votes'),
            'votes' => fn (HasMany $votes) => $votes->where('user_id', '=', $user?->id),
            'closesWith' => PollRelease::loader(),
        ];
    }

    /**
     * The episode or title whose release closes the poll.
     *
     * @return MorphTo
     */
    public function closesWith(): MorphTo
    {
        return $this->morphTo();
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
                'post_poll_option_id' => $optionID,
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
        $votedOptionID = $this->votes->first()?->post_poll_option_id;
        $isAuthor = $user !== null && $this->post->user_id === $user->id;
        $showsResults = $votedOptionID !== null || $isAuthor || $this->hasEnded();

        return [
            'options' => $this->options->map(fn (PostPollOption $option) => [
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

    /**
     * Returns the poll as the API shows it to the given user.
     *
     * @param User|null $user
     *
     * @return array
     */
    public function forResource(?User $user): array
    {
        $results = $this->resultsFor($user);

        return [
            ...$results,
            'options' => array_map(fn (array $option, int $position) => [
                ...$option,
                'subject' => PostPollOption::describe($this->options[$position]->subject),
            ], $results['options'], array_keys($results['options'])),
            'kind' => PollContent::kind($this->options)->value,
            'closesWith' => $this->closesWith === null ? null : PollRelease::forResource($this->closesWith),
        ];
    }
}
