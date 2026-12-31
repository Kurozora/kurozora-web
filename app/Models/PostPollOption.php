<?php

namespace App\Models;

use App\Enums\MediaCollection;
use App\Enums\MentionableType;
use App\Support\ClientKinds;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class PostPollOption extends KModel
{
    // Table name
    const string TABLE_NAME = 'post_poll_options';
    protected $table = self::TABLE_NAME;

    /**
     * The most characters an option has.
     */
    const int MAX_LENGTH = 25;

    /**
     * The poll the option belongs to.
     *
     * @return BelongsTo
     */
    public function poll(): BelongsTo
    {
        return $this->belongsTo(PostPoll::class, 'post_poll_id');
    }

    /**
     * The votes for the option.
     *
     * @return HasMany
     */
    public function votes(): HasMany
    {
        return $this->hasMany(PostPollVote::class);
    }

    /**
     * The title, character, person, studio or song the option stands for.
     *
     * @return MorphTo
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Returns the eager load of what the options stand for.
     *
     * @return Closure
     */
    public static function subjectLoader(): Closure
    {
        return fn (MorphTo $morphTo) => $morphTo->morphWith([
            Anime::class => ['translations', 'media'],
            Manga::class => ['translations', 'media'],
            Game::class => ['translations', 'media'],
            LiveAction::class => ['translations', 'media'],
            Character::class => ['translations', 'media'],
            Person::class => ['media'],
            Studio::class => ['media'],
            Song::class => ['translations', 'media'],
        ]);
    }

    /**
     * Returns the kind of the subject of the option.
     *
     * @return MentionableType|null
     */
    public function subjectType(): ?MentionableType
    {
        return $this->subject === null ? null : MentionableType::fromModelClass($this->subject::class);
    }

    /**
     * Returns what clients show of what an option stands for.
     *
     * @param Model|null $subject
     *
     * @return array|null
     */
    public static function describe(?Model $subject): ?array
    {
        $type = $subject === null ? null : MentionableType::fromModelClass($subject::class);

        return $type === null || !ClientKinds::canShow($subject) ? null : [
            'type' => Str::lower($type->key),
            'id' => (string) $subject->getKey(),
            'name' => $type->displayName($subject),
            'imageURL' => $type->image($subject),
            'imageColor' => static::imageColor($subject),
        ];
    }

    /**
     * Returns the background color of the image of what an option stands for.
     *
     * @param Model $subject
     *
     * @return string|null
     */
    public static function imageColor(Model $subject): ?string
    {
        $collection = match ($subject::class) {
            Anime::class, Manga::class, Game::class, LiveAction::class => MediaCollection::Poster,
            Song::class => MediaCollection::Artwork,
            default => MediaCollection::Profile,
        };
        $color = $subject->getFirstMedia($collection)?->getCustomProperty('background_color');

        return is_string($color) && preg_match('/^#[0-9a-f]{6}/i', $color) === 1 ? Str::substr($color, 0, 7) : null;
    }

    /**
     * Returns the full name of the option.
     *
     * @return string
     */
    public function name(): string
    {
        return $this->subjectType()?->displayName($this->subject) ?? $this->title;
    }
}
