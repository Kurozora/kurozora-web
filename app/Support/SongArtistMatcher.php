<?php

namespace App\Support;

use App\Enums\StaffRole;
use App\Models\Casting;
use App\Models\Character;
use App\Models\MediaCast;
use App\Models\MediaStaff;
use App\Models\Person;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Normalizer;

class SongArtistMatcher
{
    /**
     * The words that join singers in a credit.
     *
     * @var string
     */
    const string SEPARATORS = '/\s*(?:,\s*and\s+|,|、|&|＆|×|\s+x\s+|\/|\s+and\s+|\s+with\s+|\s+feat\.?\s+|\s+ft\.?\s+|\s+featuring\s+)\s*/u';

    /**
     * The castings of the titles a song belongs to.
     *
     * @var Collection
     */
    private Collection $castings;

    /**
     * The people credited with performing the theme songs of the titles.
     *
     * @var Collection
     */
    private Collection $performers;

    /**
     * Create a matcher for the cast and theme song performers of titles.
     *
     * @param Collection $castings
     * @param Collection $performers
     */
    public function __construct(Collection $castings, Collection $performers)
    {
        $this->castings = $castings;
        $this->performers = $performers;
    }

    /**
     * A matcher for the cast and theme song performers of the titles.
     *
     * @param Collection $titles
     *
     * @return self
     */
    public static function forTitles(Collection $titles): self
    {
        if ($titles->isEmpty()) {
            return new self(collect(), collect());
        }

        $castingIDs = collect();
        $performerIDs = collect();

        foreach ($titles->groupBy(fn (Model $title) => $title->getMorphClass()) as $morphClass => $titlesOfKind) {
            $titleIDs = $titlesOfKind->map(fn (Model $title) => $title->getKey())->all();
            $castingIDs = $castingIDs->merge(MediaCast::where('model_type', '=', $morphClass)->whereIn('model_id', $titleIDs)->pluck('casting_id'));
            $performerIDs = $performerIDs->merge(MediaStaff::where('model_type', '=', $morphClass)->whereIn('model_id', $titleIDs)->where('staff_role_id', '=', StaffRole::ThemeSongPerformance)->pluck('person_id'));
        }

        return new self(
            Casting::whereKey($castingIDs->unique()->all())->with(['character.translations', 'person'])->get(),
            Person::whereKey($performerIDs->unique()->all())->get()
        );
    }

    /**
     * The singers a credit names.
     *
     * @param string $credit
     *
     * @return array Each singer's name, the character they sing as, and their name in another script.
     */
    public static function singers(string $credit): array
    {
        $credit = strtr($credit, ['（' => '(', '）' => ')', '【' => '[', '】' => ']', ' ' => ' ']);
        $credit = preg_replace('/\[\s*(?:CV|Cv|cv|C\.V\.)\s*[.:：]?\s*([^\]]+)]/u', ' (CV: $1)', $credit);
        $credit = preg_replace('/\[([^\]]*)]/u', ', $1, ', $credit);

        $groups = [];
        $masked = preg_replace_callback('/\([^()]*\)/u', function (array $match) use (&$groups) {
            $groups[] = $match[0];

            return "\u{E000}" . (count($groups) - 1) . "\u{E001}";
        }, $credit);
        $unmask = fn (string $part) => preg_replace_callback("/\u{E000}(\d+)\u{E001}/u", fn (array $match) => $groups[(int) $match[1]], $part);
        $singers = [];

        foreach (preg_split(self::SEPARATORS, $masked) as $part) {
            $singer = self::singer(trim($unmask($part)));

            if ($singer !== null) {
                $singers[] = $singer;
            }
        }

        return $singers;
    }

    /**
     * The castings of the singers a credit names, in credit order.
     *
     * @param string $credit
     *
     * @return array The castings to link and the names left without a match.
     */
    public function match(string $credit): array
    {
        $matches = [];
        $unmatched = [];

        foreach (self::singers($credit) as $singer) {
            $casting = $this->castingFor($singer);

            if ($casting === null) {
                $unmatched[] = $singer['label'];
                continue;
            }

            $identity = ($casting['character_id'] ?? '') . ':' . ($casting['person_id'] ?? '') . ':' . ($casting['language_id'] ?? '');
            $matches[$identity] ??= $casting + ['position' => count($matches) + 1];
        }

        return ['matches' => array_values($matches), 'unmatched' => $unmatched];
    }

    /**
     * An artist credit without the end of the song title an old import left in front of it.
     *
     * @param string|null $credit
     *
     * @return string|null
     */
    public static function cleanCredit(?string $credit): ?string
    {
        return $credit !== null && preg_match('/^.*"\s{2,}(\S.*)$/su', $credit, $match) === 1 ? trim($match[1]) : $credit;
    }

    /**
     * The words of a name in a form that ignores case, accents, punctuation, long vowels and order.
     *
     * @param string|null $name
     *
     * @return string
     */
    public static function nameKey(?string $name): string
    {
        $name = mb_strtolower(trim((string) $name));
        $name = preg_replace('/\p{Mn}+/u', '', Normalizer::normalize($name, Normalizer::FORM_D) ?: $name);
        $name = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $name);
        $name = preg_replace(['/ou/u', '/([aeiou])\1+/u'], ['o', '$1'], $name);
        $words = array_filter(explode(' ', $name), fn (string $word) => $word !== '');
        sort($words);

        return implode(' ', $words);
    }

    /**
     * A singer as a credit names them.
     *
     * @param string $part
     *
     * @return array|null
     */
    private static function singer(string $part): ?array
    {
        $part = trim(preg_replace('/\s*\([^()]*(?:\d|version|ver\.)[^()]*\)\s*/iu', ' ', $part));

        if ($part === '' || mb_strlen($part) > 255) {
            return null;
        }

        if (preg_match('/^(.+?)\s*\(\s*(?:CV|Cv|cv|C\.V\.)\s*[.:：]?\s*(.+?)\s*\)$/u', $part, $match)) {
            return ['label' => $part, 'character' => trim($match[1]), 'person' => trim($match[2]), 'alternative' => null, 'isCharacterCertain' => true];
        }

        if (preg_match('/^(.+?)\s*\((.+?)\)$/u', $part, $match)) {
            $isOtherScript = preg_match('/[\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}]/u', $match[2]) === 1;

            return $isOtherScript
                ? ['label' => $part, 'character' => null, 'person' => trim($match[1]), 'alternative' => trim($match[2]), 'isCharacterCertain' => false]
                : ['label' => $part, 'character' => trim($match[1]), 'person' => trim($match[2]), 'alternative' => null, 'isCharacterCertain' => false];
        }

        return ['label' => $part, 'character' => null, 'person' => $part, 'alternative' => null, 'isCharacterCertain' => false];
    }

    /**
     * The casting of one singer.
     *
     * @param array $singer
     *
     * @return array|null
     */
    private function castingFor(array $singer): ?array
    {
        if ($singer['character'] !== null) {
            $casting = $this->characterCasting($singer['character'], $singer['person']);

            if ($casting !== null) {
                return $this->castingAttributes($casting);
            }

            $singer = $singer['isCharacterCertain']
                ? ['alternative' => null] + $singer
                : ['person' => $singer['character'], 'alternative' => $singer['person']] + $singer;
        }

        $personKey = self::nameKey($singer['person']);
        $alternativeKey = self::nameKey($singer['alternative']);
        $personKeys = array_values(array_filter(array($personKey, $alternativeKey)));
        $people = $this->performers->filter(fn (Person $person) => $this->isNamed($person, $personKeys));

        if ($people->isEmpty()) {
            $people = $this->castings->pluck('person')->filter()->unique('id')->filter(fn (Person $person) => $this->isNamed($person, $personKeys));
        }

        return $people->count() === 1
            ? ['character_id' => null, 'person_id' => $people->first()->id, 'language_id' => null]
            : null;
    }

    /**
     * The casting where the person voices the character.
     *
     * @param string $characterName
     * @param string $personName
     *
     * @return Casting|null
     */
    private function characterCasting(string $characterName, string $personName): ?Casting
    {
        $personKey = self::nameKey($personName);
        $castingsOfPerson = $this->castings->filter(fn (Casting $casting) => $casting->person !== null && $this->isNamed($casting->person, array($personKey)));
        $characterWords = explode(' ', self::nameKey($characterName));
        $castingsOfCharacter = $castingsOfPerson->filter(fn (Casting $casting) => $casting->character !== null && $this->characterKeys($casting->character)->contains(fn (string $key) => empty(array_diff($characterWords, explode(' ', $key)))));

        if ($castingsOfCharacter->isEmpty()) {
            $castingsOfCharacter = $castingsOfPerson->filter(fn (Casting $casting) => $casting->character !== null && $this->isSpelledAlike($characterWords, $casting->character));
        }

        return $castingsOfCharacter->pluck('character_id')->unique()->count() === 1 ? $castingsOfCharacter->first() : null;
    }

    /**
     * Whether a word of the credited name is a near spelling of a word of the character's names.
     *
     * @param string[]  $creditedWords
     * @param Character $character
     *
     * @return bool
     */
    private function isSpelledAlike(array $creditedWords, Character $character): bool
    {
        $characterWords = $this->characterKeys($character)->flatMap(fn (string $key) => explode(' ', $key));

        foreach ($creditedWords as $creditedWord) {
            foreach ($characterWords as $characterWord) {
                $longestLength = max(mb_strlen($creditedWord), mb_strlen($characterWord));

                if (min(mb_strlen($creditedWord), mb_strlen($characterWord)) >= 3 && levenshtein($creditedWord, $characterWord) <= ($longestLength >= 5 ? 2 : 1)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether one of a person's names has one of the keys.
     *
     * @param Person   $person
     * @param string[] $keys
     *
     * @return bool
     */
    private function isNamed(Person $person, array $keys): bool
    {
        $names = [
            $person->first_name . ' ' . $person->last_name,
            $person->family_name . $person->given_name,
            ...array_filter($person->alternative_names?->getArrayCopy() ?? [], 'is_string'),
        ];

        foreach ($names as $name) {
            $key = self::nameKey($name);

            if ($key !== '' && in_array($key, $keys, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The name keys of a character.
     *
     * @param Character $character
     *
     * @return Collection
     */
    private function characterKeys(Character $character): Collection
    {
        return $character->translations
            ->pluck('name')
            ->merge(array_filter($character->nicknames?->getArrayCopy() ?? [], 'is_string'))
            ->map(fn (?string $name) => self::nameKey($name))
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * The values that identify a casting.
     *
     * @param Casting $casting
     *
     * @return array
     */
    private function castingAttributes(Casting $casting): array
    {
        return [
            'character_id' => $casting->character_id,
            'person_id' => $casting->person_id,
            'language_id' => $casting->getRawOriginal('language_id'),
        ];
    }
}
