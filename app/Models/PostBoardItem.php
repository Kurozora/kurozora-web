<?php

namespace App\Models;

use App\Enums\MentionableType;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PostBoardItem extends KModel
{
    // Table name
    const string TABLE_NAME = 'post_board_items';
    protected $table = self::TABLE_NAME;

    /**
     * The board the item belongs to.
     *
     * @return BelongsTo
     */
    public function board(): BelongsTo
    {
        return $this->belongsTo(PostBoard::class, 'post_board_id');
    }

    /**
     * The title, character, person, studio or song the item stands for.
     *
     * @return MorphTo
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Returns the kind of what the item stands for.
     *
     * @return MentionableType|null
     */
    public function subjectType(): ?MentionableType
    {
        return $this->subject === null ? null : MentionableType::fromModelClass($this->subject::class);
    }

    /**
     * Returns the name of the item.
     *
     * @return string
     */
    public function name(): string
    {
        return $this->subjectType()?->displayName($this->subject) ?? '';
    }

    /**
     * Returns the shape of the item's image.
     *
     * @return string
     */
    public function shape(): string
    {
        return match ($this->subjectType()?->value) {
            MentionableType::Anime => 'poster',
            MentionableType::Manga => 'book',
            MentionableType::LiveAction => 'film',
            MentionableType::Game => 'square',
            MentionableType::Song => 'album',
            default => 'circle',
        };
    }
}
