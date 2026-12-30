<?php

namespace App\Models;

use App\Enums\ReactionType;
use App\Parsers\MentionParser;
use App\Support\SoftDeleteCascade;
use App\Traits\Model\HidesMutedContent;
use App\Traits\Model\Reactable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Markdown;

class Comment extends KModel
{
    use HidesMutedContent,
        Reactable,
        SoftDeletes;

    // Table name
    const string TABLE_NAME = 'comments';
    protected $table = self::TABLE_NAME;

    // Text limit on content
    const int MAX_CONTENT_LENGTH = 280;

    // Furthest second of a video that can be commented on
    const int MAX_POSITION = 86400;

    // Number of bars the busiest moments of a video are drawn with
    const int ACTIVITY_BAR_COUNT = 100;

    // Number of hearts that make a comment stand out
    const int WELL_LIKED_COUNT = 5;

    // Number of comments that can stand out at once
    const int WELL_LIKED_LIMIT = 3;

    /**
     * Whether the comment is one of the most liked.
     *
     * @var bool
     */
    public bool $isWellLiked = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'is_spoiler' => 'bool',
            'is_nsfw' => 'bool',
            'is_nsfl' => 'bool',
            'is_locked' => 'bool',
            'is_pinned' => 'bool',
        ];
    }

    /**
     * Bootstrap the model and its traits.
     */
    protected static function boot(): void
    {
        parent::boot();

        SoftDeleteCascade::register(static::class, fn (Comment $comment) => $comment->replies());

        static::saving(function (Comment $comment) {
            if (!$comment->isDirty('content')) {
                return;
            }

            $comment->content = trim($comment->content);

            // Mentions need the ID of a saved comment.
            $comment->render($comment->exists ? $comment->parsedMentions() : $comment->content);
        });

        static::created(function (Comment $comment) {
            $markdown = $comment->parsedMentions();

            if ($markdown === $comment->content_markdown) {
                return;
            }

            $comment->syncOriginal();
            $comment->render($markdown);
            $comment->saveQuietly();
        });
    }

    /**
     * Returns the content with links in place of its mentions.
     *
     * @return string
     */
    private function parsedMentions(): string
    {
        return (string) (new MentionParser($this))->parse($this->content);
    }

    /**
     * Fills the formatted versions of the content.
     *
     * @param string $markdown
     *
     * @return void
     */
    private function render(string $markdown): void
    {
        $this->content_markdown = $markdown;
        $this->content_html = trim(Markdown::parse(nl2br(e($markdown))));
    }

    /**
     * Returns the reaction type to counter column map for the comment.
     *
     * @return array
     */
    public static function reactionCountColumns(): array
    {
        return [
            ReactionType::Heart => 'likes_count',
        ];
    }

    /**
     * Get the commentable entity that the comment belongs to.
     *
     * @return MorphTo
     */
    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The user the comment belongs to.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The mentions in the comment.
     *
     * @return MorphMany
     */
    public function mentionModels(): MorphMany
    {
        return $this->morphMany(Mention::class, 'model');
    }

    /**
     * The replies to the comment.
     *
     * @return HasMany
     */
    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'comment_id');
    }

    /**
     * Replies to the comment as the given user.
     *
     * @param User   $user
     * @param string $content
     * @param array  $attributes
     *
     * @return Comment
     * @throws AuthorizationException
     */
    public function replyAsUser(User $user, string $content, array $attributes = []): Comment
    {
        // Replies to a reply belong to the comment that started it.
        if ($this->comment_id !== null) {
            return Comment::findOrFail($this->comment_id)
                ->replyAsUser($user, $content, $attributes);
        }

        if (!$user->canInteractWith($this->user)) {
            throw new AuthorizationException(__('You are not allowed to engage with this user.'));
        }

        if ($this->is_locked) {
            throw new AuthorizationException(__('This comment doesn’t take replies anymore.'));
        }

        return $this->commentable()
            ->withoutGlobalScopes()
            ->firstOrFail()
            ->commentAsUser($user, $content, [
                ...$attributes,
                'comment_id' => $this->id,
                'position' => $this->position,
            ]);
    }

    /**
     * Loads everything the comment's API resource shows.
     *
     * @param Builder   $query
     * @param User|null $user
     *
     * @return Builder
     */
    public function scopeForResource(Builder $query, ?User $user): Builder
    {
        return $query->with(array_filter([
            'user' => fn (BelongsTo $belongsTo) => $belongsTo->withProfileEagerLoad($user),
            'reactions' => static::reactionsLoader($user),
        ]));
    }

    /**
     * Filters out the comments the given user doesn't want to see or isn't allowed to.
     *
     * @param Builder   $query
     * @param User|null $user
     *
     * @return Builder
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user === null) {
            return $query;
        }

        return $query->whereNot($this->mutedCondition($user))
            ->whereHas('user', fn (Builder $query) => $query->visibleTo($user));
    }

    /**
     * Limits the comments to the ones that aren't replies.
     *
     * @param Builder $query
     *
     * @return Builder
     */
    public function scopeNoReplies(Builder $query): Builder
    {
        return $query->whereNull($query->qualifyColumn('comment_id'));
    }

    /**
     * Toggle the spoiler status of the comment.
     * Pass a value to set the spoiler value to your desired state.
     *
     * @param bool|null $spoiler
     *
     * @return Comment
     */
    public function toggleSpoiler(?bool $spoiler = null): Comment
    {
        return tap($this)->update([
            'is_spoiler' => $spoiler ?? !$this->is_spoiler,
        ]);
    }

    /**
     * Toggle the NSFW status of the comment.
     * Pass a value to set the NSFW value to your desired state.
     *
     * @param bool|null $nsfw
     *
     * @return Comment
     */
    public function toggleNSFW(?bool $nsfw = null): Comment
    {
        return tap($this)->update([
            'is_nsfw' => $nsfw ?? !$this->is_nsfw,
        ]);
    }

    /**
     * Toggle the NSFL status of the comment.
     * Pass a value to set the NSFL value to your desired state.
     *
     * @param bool|null $nsfl
     *
     * @return Comment
     */
    public function toggleNSFL(?bool $nsfl = null): Comment
    {
        return tap($this)->update([
            'is_nsfl' => $nsfl ?? !$this->is_nsfl,
        ]);
    }

    /**
     * Toggle the lock status of the comment.
     * Pass a value to set the lock value to your desired state.
     *
     * @param bool|null $lock
     *
     * @return Comment
     */
    public function toggleLock(?bool $lock = null): Comment
    {
        return tap($this)->update([
            'is_locked' => $lock ?? !$this->is_locked,
        ]);
    }
}
