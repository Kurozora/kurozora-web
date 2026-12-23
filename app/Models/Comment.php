<?php

namespace App\Models;

use App\Parsers\MentionParser;
use App\Traits\Model\HasComments;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Markdown;

class Comment extends KModel
{
    use HasComments,
        SoftDeletes;

    // Table name
    const string TABLE_NAME = 'comments';
    protected $table = self::TABLE_NAME;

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

        static::saving(function (Comment $comment) {
            // Pre-populate id, otherwise MentionParser can't
            // associate the FeedMessage model to a mentioned
            // model. We could of course move the parsing logic
            // to the `saved` static method, but then the parsed
            // content won't be available by the time we use the
            // created model. Also, one less query this way.
            if (empty($comment->id)) {
                $id = Comment::max('id');
                $comment->id = (int) $id + 1;
            }

            // Strip HTML tags
            $comment->content = strip_tags(trim(Markdown::parse(nl2br($comment->content))));

            // Parse mentions
            $parser = new MentionParser($comment, $comment->mentionCandidates ?? []);
            $comment->content_markdown = $parser->parse($comment->content);

            // Render markdown
            $comment->content_html = trim(Markdown::parse(nl2br($comment->content_markdown)));
        });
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
