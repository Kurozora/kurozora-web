<?php

namespace App\Support;

use App\Enums\MentionableType;
use App\Enums\PollKind;
use App\Models\Post;
use App\Models\PostPollOption;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PollContent
{
    // Most characters of one and of all options that are shown as large type
    const array WORD_PAIR_LIMITS = [8, 14];
    const array SHORT_LIMITS = [8, 18];

    // Matches text that only consists of emoji
    const string EMOJI_PATTERN = '/^(?=.*\p{Extended_Pictographic}|.*[\x{1F1E6}-\x{1F1FF}])[\p{Extended_Pictographic}\p{Emoji_Modifier}\x{1F1E6}-\x{1F1FF}\x{200D}\x{FE0F}\s]+$/u';

    /**
     * Returns the kind of a poll with the given options.
     *
     * @param Collection<int, PostPollOption> $options
     *
     * @return PollKind
     */
    public static function kind(Collection $options): PollKind
    {
        $types = $options->map(fn (PostPollOption $option) => $option->subjectType()?->value)->filter();
        $areAll = fn (array $values) => $types->every(fn (int $type) => in_array($type, $values, true));

        if ($types->isNotEmpty()) {
            return match (true) {
                $options->count() === 2 && $types->count() === 2 => PollKind::Pair(),
                $areAll([MentionableType::Song]) => PollKind::Songs(),
                $areAll([MentionableType::Anime, MentionableType::Manga, MentionableType::Game, MentionableType::LiveAction]) => PollKind::Titles(),
                $areAll([MentionableType::Character, MentionableType::Person, MentionableType::Studio]) => PollKind::Faces(),
                default => PollKind::Mixed(),
            };
        }

        $words = $options->pluck('title')->toBase();
        $fits = fn (array $limits) => $words->every(fn (string $word) => Str::length($word) <= $limits[0])
            && Str::length($words->join('')) <= $limits[1];

        return match (true) {
            $words->every(fn (string $word) => preg_match(self::EMOJI_PATTERN, $word) === 1 && grapheme_strlen($word) <= 3) => PollKind::Emoji(),
            $words->count() === 2 && static::areYesAndNo($words) => PollKind::YesOrNo(),
            $words->count() === 2 && $fits(self::WORD_PAIR_LIMITS) => PollKind::WordPair(),
            $fits(self::SHORT_LIMITS) => PollKind::Short(),
            default => PollKind::Words(),
        };
    }

    /**
     * Returns the text of the post without links and custom emoji.
     *
     * @param Post $post
     *
     * @return string
     */
    public static function question(Post $post): string
    {
        $text = html_entity_decode(strip_tags(str_replace(['<br', '</p>'], [' <br', '</p> '], (string) $post->content_html)), ENT_QUOTES | ENT_HTML5);

        return Str::squish(preg_replace(['/https?:\/\/\S+/', '/:[\w+\-]+:/'], '', Post::maskSpoilers($text)));
    }

    /**
     * Whether the word is the answer yes.
     *
     * @param string $word
     *
     * @return bool
     */
    public static function isYes(string $word): bool
    {
        return in_array(Str::lower($word), ['yes', Str::lower(__('Yes'))], true);
    }

    /**
     * Whether the words are the answers yes and no.
     *
     * @param Collection $words
     *
     * @return bool
     */
    private static function areYesAndNo(Collection $words): bool
    {
        $words = $words->map(fn (string $word) => Str::lower($word));
        $answers = [['yes', 'no'], [Str::lower(__('Yes')), Str::lower(__('No'))]];

        return array_any($answers, fn (array $pair) => $words->diff($pair)->isEmpty());
    }
}
