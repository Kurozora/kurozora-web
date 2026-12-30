<?php

namespace App\Models;

use App\Support\RecapDeck;
use Closure;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostRecap extends KModel
{
    // Table name
    const string TABLE_NAME = 'post_recaps';
    protected $table = self::TABLE_NAME;

    /**
     * The most cards a post shows.
     */
    const int MAX_CARDS = 10;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'cards' => 'array',
        ];
    }

    /**
     * The post the Re:CAP belongs to.
     *
     * @return BelongsTo
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * Returns the validation rules of a new post's Re:CAP.
     *
     * @param string $prefix
     *
     * @return array
     */
    public static function rules(string $prefix = ''): array
    {
        return [
            "{$prefix}recap" => ['bail', 'sometimes', 'nullable', 'array', static::cardsRule()],
            "{$prefix}recap.year" => ['bail', "required_with:{$prefix}recap", 'integer', 'digits:4'],
            "{$prefix}recap.month" => ['bail', "required_with:{$prefix}recap", 'integer', 'between:0,12'],
            "{$prefix}recap.cards" => ['bail', "required_with:{$prefix}recap", 'array', 'min:1', 'max:' . self::MAX_CARDS],
            "{$prefix}recap.cards.*" => ['bail', 'required', 'string', 'max:50', 'distinct'],
        ];
    }

    /**
     * Returns the validation rule that checks whether the author has the picked cards.
     *
     * @return Closure
     */
    private static function cardsRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $user = auth()->user();
            $keys = is_array($value) ? $value['cards'] ?? null : null;

            if ($user === null || !is_array($keys) || !is_numeric($value['year'] ?? null) || !is_numeric($value['month'] ?? null)) {
                return;
            }

            $deck = new RecapDeck($user, (int) $value['year'], (int) $value['month']);

            if (array_diff(array_filter($keys, is_string(...)), array_keys($deck->titles())) !== []) {
                $fail(__('Your Re:CAP doesn’t have this card.'));
            }
        };
    }

    /**
     * Returns the Re:CAP a client describes without saving it.
     *
     * @param array|null $recap
     *
     * @return PostRecap|null
     */
    public static function makeFrom(?array $recap): ?PostRecap
    {
        $recap = static::toKeep($recap);

        return $recap === null ? null : new PostRecap($recap);
    }

    /**
     * Saves the Re:CAP for the given post.
     *
     * @param Post $post
     *
     * @return void
     */
    public function attachTo(Post $post): void
    {
        $post->recap()->save($this);
    }

    /**
     * Returns the cards of the given author's period.
     *
     * @param User $author
     *
     * @return RecapDeck
     */
    public function deck(User $author): RecapDeck
    {
        return new RecapDeck($author, $this->year, $this->month);
    }

    /**
     * Returns the Re:CAP as clients show it.
     *
     * @param User $author
     *
     * @return array
     */
    public function forResource(User $author): array
    {
        return [
            'year' => $this->year,
            'month' => $this->month,
            'title' => $this->deck($author)->title(),
            'cards' => $this->cards,
        ];
    }

    /**
     * Returns the Re:CAP that is kept in a draft.
     *
     * @param array|null $recap
     *
     * @return array|null
     */
    public static function toKeep(?array $recap): ?array
    {
        return empty($recap) ? null : [
            'year' => (int) $recap['year'],
            'month' => (int) $recap['month'],
            'cards' => array_values($recap['cards']),
        ];
    }
}
