<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class UserMutedWord extends KModel
{
    // Table name
    const string TABLE_NAME = 'user_muted_words';
    protected $table = self::TABLE_NAME;

    /**
     * The most characters a muted word has.
     */
    const int MAX_LENGTH = 50;

    /**
     * The most words a user can mute.
     */
    const int MAX_COUNT = 100;

    /**
     * The characters of scripts that put spaces between words.
     */
    private const string SPACED_CHARACTERS = '[\p{Latin}\p{Cyrillic}\p{Greek}\p{Arabic}\p{Hebrew}\p{N}_]';

    /**
     * The user who muted the word.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The word as it's stored and compared.
     *
     * @param string $word
     *
     * @return string
     */
    public static function normalize(string $word): string
    {
        return Str::lower(Str::squish($word));
    }

    /**
     * The regular expression matching any of the words in MySQL and PHP.
     *
     * @param Collection $words
     *
     * @return string|null
     */
    public static function pattern(Collection $words): ?string
    {
        if ($words->isEmpty()) {
            return null;
        }

        return $words->map(function (string $word) {
            $characters = self::SPACED_CHARACTERS;

            return implode([
                preg_match("/^$characters/u", $word) ? "(?<!$characters)" : '',
                str_replace(' ', '[\s\-]+', preg_quote($word, '/')),
                preg_match("/$characters$/u", $word) ? "(?!$characters)" : '',
            ]);
        })->implode('|');
    }
}
