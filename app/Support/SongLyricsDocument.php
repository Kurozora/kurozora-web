<?php

namespace App\Support;

use App\Exceptions\LyricsImportException;
use App\Models\MediaArtist;
use App\Models\Song;
use App\Models\SongLyric;
use App\Models\SongLyricLine;
use App\Models\SongLyricWord;
use App\Services\SongLyricsImporter;
use Illuminate\Support\Collection;

class SongLyricsDocument
{
    /**
     * The longest name of a singer, in characters.
     *
     * @var int
     */
    const int MAX_AGENT_NAME_LENGTH = 100;

    /**
     * Returns the lyrics in a document from the editor, in the form the importer saves.
     *
     * @param mixed     $document
     * @param Song|null $song The song whose artists the singers can be.
     *
     * @return array
     * @throws LyricsImportException
     */
    public static function toLyrics(mixed $document, ?Song $song = null): array
    {
        if (!is_array($document)) {
            throw new LyricsImportException(__('The lyrics couldn’t be read.'));
        }

        $language = SongLyricsImporter::languageTag(is_string($document['language'] ?? null) ? $document['language'] : null)
            ?? throw new LyricsImportException(__('Pick the language the lyrics are in.'));
        $agents = self::agents($document['agents'] ?? [], $song);
        $documentLines = $document['lines'] ?? null;

        if (!is_array($documentLines) || !array_is_list($documentLines) || empty($documentLines)) {
            throw new LyricsImportException(__('Add at least one line.'));
        }

        $lines = [];
        $trackLines = [];
        $wordCount = 0;

        foreach ($documentLines as $index => $documentLine) {
            $number = $index + 1;

            if (!is_array($documentLine)) {
                throw new LyricsImportException(__('Line :number couldn’t be read.', ['number' => $number]));
            }

            $lineKey = 'L' . $number;
            [$beginMs, $endMs] = self::timeRange($documentLine['beginMs'] ?? null, $documentLine['endMs'] ?? null, __('Line :number ends before it starts.', ['number' => $number]));
            $agent = $documentLine['agent'] ?? null;
            $songPart = $documentLine['songPart'] ?? null;

            if ($agent !== null && !in_array($agent, array_column($agents, 'key'), true)) {
                throw new LyricsImportException(__('Line :number has a singer that isn’t in the list of singers.', ['number' => $number]));
            }

            if ($songPart !== null && SongLyricsImporter::songPart(is_string($songPart) ? $songPart : null) === null) {
                throw new LyricsImportException(__('Line :number has a song part that isn’t valid.', ['number' => $number]));
            }

            $lines[] = [
                'kind' => 'original',
                'language' => $language,
                'line_key' => $lineKey,
                'position' => $number,
                'begin_ms' => $beginMs,
                'end_ms' => $endMs,
                'agent' => $agent,
                'song_part' => $songPart,
                'text' => self::text($documentLine['text'] ?? null, __('Line :number has no text.', ['number' => $number])),
                'words' => self::words($documentLine['words'] ?? [], $beginMs, $endMs, $number, $wordCount),
            ];

            foreach (['translations' => 'translation', 'transliterations' => 'transliteration'] as $documentKey => $kind) {
                $tracks = $documentLine[$documentKey] ?? [];

                if (!is_array($tracks) || !array_is_list($tracks)) {
                    throw new LyricsImportException(__('Line :number couldn’t be read.', ['number' => $number]));
                }

                foreach ($tracks as $track) {
                    $trackLanguage = SongLyricsImporter::languageTag(is_string($track['language'] ?? null) ? $track['language'] : null)
                        ?? throw new LyricsImportException(__('A translation or pronunciation of line :number doesn’t say which language it’s in.', ['number' => $number]));
                    $trackKey = $kind . '|' . $trackLanguage . '|' . $lineKey;

                    if (isset($trackLines[$trackKey])) {
                        throw new LyricsImportException(__('Line :number has two translations or pronunciations in the same language.', ['number' => $number]));
                    }

                    $trackLines[$trackKey] = [
                        'kind' => $kind,
                        'language' => $trackLanguage,
                        'line_key' => $lineKey,
                        'position' => $number,
                        'begin_ms' => null,
                        'end_ms' => null,
                        'agent' => null,
                        'song_part' => null,
                        'text' => self::text($track['text'] ?? null, __('A translation or pronunciation of line :number has no text.', ['number' => $number])),
                        'words' => $kind === 'transliteration' ? self::words($track['words'] ?? [], $beginMs, $endMs, $number, $wordCount) : [],
                    ];
                }
            }

            if (count($lines) + count($trackLines) > SongLyricsImporter::MAX_LINES) {
                throw new LyricsImportException(__('The lyrics have more than :max lines.', ['max' => SongLyricsImporter::MAX_LINES]));
            }
        }

        $hasTimedWords = collect($lines)->contains(fn (array $line) => !empty($line['words']));
        $hasTimedLines = collect($lines)->contains(fn (array $line) => $line['begin_ms'] !== null);

        return [
            'language' => $language,
            'timing' => $hasTimedWords ? 'word' : ($hasTimedLines ? 'line' : 'none'),
            'leading_silence_ms' => self::signedTime($document['leadingSilenceMs'] ?? null),
            'lyric_offset_ms' => self::signedTime($document['lyricOffsetMs'] ?? null),
            'duration_ms' => self::duration($document['durationMs'] ?? null),
            'agents' => $agents,
            'lines' => array_merge($lines, array_values($trackLines)),
        ];
    }

    /**
     * Returns the document the editor and the API use for the lyrics.
     *
     * @param array $lyrics
     *
     * @return array
     */
    public static function fromLyrics(array $lyrics): array
    {
        $tracks = collect($lyrics['lines'])
            ->reject(fn (array $line) => $line['kind'] === 'original')
            ->groupBy('line_key');
        $words = fn (array $lineWords) => array_map(fn (array $word) => [
            'beginMs' => $word['begin_ms'],
            'endMs' => $word['end_ms'],
            'text' => $word['text'],
            'background' => (bool) $word['is_background'],
            'trailingSpace' => (bool) $word['trailing_space'],
        ], array_values($lineWords));

        return [
            'language' => $lyrics['language'],
            'timing' => $lyrics['timing'],
            'leadingSilenceMs' => $lyrics['leading_silence_ms'],
            'lyricOffsetMs' => $lyrics['lyric_offset_ms'],
            'durationMs' => $lyrics['duration_ms'],
            'agents' => array_values($lyrics['agents'] ?? []),
            'lines' => collect($lyrics['lines'])
                ->filter(fn (array $line) => $line['kind'] === 'original')
                ->map(fn (array $line) => [
                    'key' => $line['line_key'],
                    'position' => $line['position'],
                    'songPart' => $line['song_part'],
                    'agent' => $line['agent'],
                    'beginMs' => $line['begin_ms'],
                    'endMs' => $line['end_ms'],
                    'text' => $line['text'],
                    'words' => $words($line['words']),
                    'translations' => ($tracks->get($line['line_key']) ?? collect())
                        ->where('kind', '=', 'translation')
                        ->map(fn (array $track) => ['language' => $track['language'], 'text' => $track['text']])
                        ->values()
                        ->all(),
                    'transliterations' => ($tracks->get($line['line_key']) ?? collect())
                        ->where('kind', '=', 'transliteration')
                        ->map(fn (array $track) => ['language' => $track['language'], 'text' => $track['text'], 'words' => $words($track['words'])])
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Returns the saved lyrics in the form the importer saves.
     *
     * @param SongLyric $lyric
     *
     * @return array
     */
    public static function lyricsOf(SongLyric $lyric): array
    {
        $lyric->loadMissing(['lines.words']);

        return [
            'language' => $lyric->language,
            'timing' => $lyric->timing,
            'leading_silence_ms' => $lyric->leading_silence_ms,
            'lyric_offset_ms' => $lyric->lyric_offset_ms,
            'duration_ms' => $lyric->duration_ms,
            'agents' => $lyric->agents ?? [],
            'lines' => $lyric->lines->map(fn (SongLyricLine $line) => [
                'kind' => $line->kind,
                'language' => $line->language,
                'line_key' => $line->line_key,
                'position' => $line->position,
                'begin_ms' => $line->begin_ms,
                'end_ms' => $line->end_ms,
                'agent' => $line->agent,
                'song_part' => $line->song_part,
                'text' => $line->text,
                'words' => $line->words->map(fn (SongLyricWord $word) => [
                    'begin_ms' => $word->begin_ms,
                    'end_ms' => $word->end_ms,
                    'text' => $word->text,
                    'is_background' => $word->is_background,
                    'trailing_space' => $word->trailing_space,
                ])->all(),
            ])->all(),
        ];
    }

    /**
     * The summary of the lyrics as people read it.
     *
     * @param array       $lyrics
     * @param string|null $source
     *
     * @return string
     */
    public static function summary(array $lyrics, ?string $source = 'user'): string
    {
        return SongLyric::summaryOf($lyrics['language'], $lyrics['timing'], $source, count(array_filter($lyrics['lines'], fn (array $line) => $line['kind'] === 'original')));
    }

    /**
     * The lines of the lyrics as unsaved models with their words.
     *
     * @param array $lyrics
     *
     * @return Collection
     */
    public static function lineModels(array $lyrics): Collection
    {
        return collect($lyrics['lines'])->map(function (array $line) {
            $model = new SongLyricLine(array_diff_key($line, ['words' => true]));

            return $model->setRelation('words', collect($line['words'])->values()->map(fn (array $word, int $position) => new SongLyricWord($word + ['position' => $position])));
        });
    }

    /**
     * Returns the singers once each is known to be valid.
     *
     * @param mixed     $agents
     * @param Song|null $song
     *
     * @return array
     * @throws LyricsImportException
     */
    private static function agents(mixed $agents, ?Song $song): array
    {
        if (!is_array($agents) || !array_is_list($agents)) {
            throw new LyricsImportException(__('The list of singers couldn’t be read.'));
        }

        if (count($agents) > SongLyricsImporter::MAX_AGENTS) {
            throw new LyricsImportException(__('The lyrics name more than :max singers.', ['max' => SongLyricsImporter::MAX_AGENTS]));
        }

        $artistIdentities = null;
        $validAgents = [];

        foreach ($agents as $agent) {
            $key = SongLyricsImporter::identifier(is_string($agent['key'] ?? null) ? $agent['key'] : null);
            $type = $agent['type'] ?? 'person';
            $name = is_string($agent['name'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $agent['name'])) : '';
            $artist = array_filter([
                'characterID' => self::catalogID($agent['characterID'] ?? null),
                'personID' => self::catalogID($agent['personID'] ?? null),
            ]);

            if ($key === null || isset($validAgents[$key])) {
                throw new LyricsImportException(__('Each singer needs a different key of up to 16 letters or numbers.'));
            }

            if (!in_array($type, SongLyricsImporter::AGENT_TYPES, true)) {
                throw new LyricsImportException(__('A singer’s kind isn’t valid.'));
            }

            if (mb_strlen($name) > self::MAX_AGENT_NAME_LENGTH) {
                throw new LyricsImportException(__('A singer’s name is longer than :max characters.', ['max' => self::MAX_AGENT_NAME_LENGTH]));
            }

            if (!empty($artist) && $song !== null) {
                $artistIdentities ??= self::artistIdentities($song);

                if (!in_array(($artist['characterID'] ?? '') . ':' . ($artist['personID'] ?? ''), $artistIdentities, true)) {
                    throw new LyricsImportException(__('A singer is linked to an artist the song doesn’t have.'));
                }
            }

            $validAgents[$key] = ['key' => $key, 'type' => $type] + ($name === '' ? [] : ['name' => $name]) + $artist;
        }

        return array_values($validAgents);
    }

    /**
     * The singers without the catalog IDs of the artists they're linked to.
     *
     * @param array $agents
     *
     * @return array
     */
    public static function agentsForWeb(array $agents): array
    {
        return array_map(fn (array $agent) => array_diff_key($agent, ['characterID' => true, 'personID' => true]), $agents);
    }

    /**
     * Returns the parts of an unfinished document the editors read back from a draft.
     *
     * @param mixed $document
     *
     * @return array|null
     */
    public static function draft(mixed $document): ?array
    {
        $documentLines = is_array($document) ? $document['lines'] ?? null : null;

        if (!is_array($documentLines) || !array_is_list($documentLines) || empty($documentLines) || count($documentLines) > SongLyricsImporter::MAX_LINES) {
            return null;
        }

        $time = fn (mixed $value) => is_int($value) && abs($value) <= SongLyricsImporter::MAX_TIME_MS ? $value : null;
        $string = fn (mixed $value) => is_string($value) ? mb_substr($value, 0, SongLyricsImporter::MAX_LINE_LENGTH) : '';
        $words = function (mixed $list) use ($time, $string): array {
            $draftWords = array_map(fn (mixed $word) => is_array($word) ? [
                'beginMs' => $time($word['beginMs'] ?? null),
                'endMs' => $time($word['endMs'] ?? null),
                'text' => $string($word['text'] ?? null),
                'background' => (bool) ($word['background'] ?? false),
                'trailingSpace' => (bool) ($word['trailingSpace'] ?? false),
            ] : null, is_array($list) ? array_values($list) : []);

            return collect($draftWords)->contains(fn (?array $word) => $word === null || $word['beginMs'] === null || $word['endMs'] === null) ? [] : $draftWords;
        };
        $tracks = fn (mixed $list, bool $hasWords) => collect(is_array($list) ? array_values($list) : [])
            ->filter(fn (mixed $track) => is_array($track) && is_string($track['language'] ?? null))
            ->map(fn (array $track) => [
                'language' => mb_substr($track['language'], 0, 35),
                'text' => $string($track['text'] ?? null),
            ] + ($hasWords ? ['words' => $words($track['words'] ?? [])] : []))
            ->values()
            ->all();
        $lines = array_map(fn (mixed $line, int $index) => [
            'key' => 'L' . ($index + 1),
            'position' => $index + 1,
            'songPart' => is_array($line) && is_string($line['songPart'] ?? null) ? SongLyricsImporter::songPart($line['songPart']) : null,
            'agent' => is_array($line) && is_string($line['agent'] ?? null) ? mb_substr($line['agent'], 0, 35) : null,
            'beginMs' => is_array($line) ? $time($line['beginMs'] ?? null) : null,
            'endMs' => is_array($line) ? $time($line['endMs'] ?? null) : null,
            'text' => is_array($line) ? $string($line['text'] ?? null) : '',
            'words' => is_array($line) ? $words($line['words'] ?? []) : [],
            'translations' => is_array($line) ? $tracks($line['translations'] ?? [], false) : [],
            'transliterations' => is_array($line) ? $tracks($line['transliterations'] ?? [], true) : [],
        ], $documentLines, array_keys($documentLines));
        $agents = collect(is_array($document['agents'] ?? null) ? array_values($document['agents']) : [])
            ->filter(fn (mixed $agent) => is_array($agent) && is_string($agent['key'] ?? null))
            ->take(SongLyricsImporter::MAX_AGENTS)
            ->map(fn (array $agent) => array_filter([
                'key' => mb_substr($agent['key'], 0, 35),
                'type' => is_string($agent['type'] ?? null) ? mb_substr($agent['type'], 0, 35) : 'person',
                'name' => is_string($agent['name'] ?? null) ? mb_substr($agent['name'], 0, self::MAX_AGENT_NAME_LENGTH) : null,
                'characterID' => is_scalar($agent['characterID'] ?? null) ? (string) $agent['characterID'] : null,
                'personID' => is_scalar($agent['personID'] ?? null) ? (string) $agent['personID'] : null,
            ], fn (mixed $value) => $value !== null))
            ->values()
            ->all();
        $hasTimedWords = collect($lines)->contains(fn (array $line) => !empty($line['words']));
        $hasTimedLines = collect($lines)->contains(fn (array $line) => $line['beginMs'] !== null);

        return [
            'source' => 'user',
            'language' => is_string($document['language'] ?? null) ? mb_substr($document['language'], 0, 35) : '',
            'timing' => $hasTimedWords ? 'word' : ($hasTimedLines ? 'line' : 'none'),
            'leadingSilenceMs' => $time($document['leadingSilenceMs'] ?? null),
            'lyricOffsetMs' => $time($document['lyricOffsetMs'] ?? null),
            'durationMs' => $time($document['durationMs'] ?? null),
            'agents' => $agents,
            'lines' => $lines,
        ];
    }

    /**
     * A document whose singers name their artist by its position in the song's list.
     *
     * @param array $document
     * @param Song  $song
     *
     * @return array
     */
    public static function withArtistPositions(array $document, Song $song): array
    {
        $positions = array_flip(self::artistIdentities($song));
        $document['agents'] = array_map(function (array $agent) use ($positions) {
            $identity = ($agent['characterID'] ?? '') . ':' . ($agent['personID'] ?? '');
            $position = $identity === ':' ? null : $positions[$identity] ?? null;

            return array_diff_key($agent, ['characterID' => true, 'personID' => true]) + ($position === null ? [] : ['artist' => $position + 1]);
        }, $document['agents'] ?? []);

        return $document;
    }

    /**
     * A document whose singers name their artist by its catalog IDs.
     *
     * @param mixed $document
     * @param Song  $song
     *
     * @return mixed
     */
    public static function withArtistIDs(mixed $document, Song $song): mixed
    {
        if (!is_array($document) || !is_array($document['agents'] ?? null)) {
            return $document;
        }

        $identities = self::artistIdentities($song);
        $document['agents'] = array_map(function (mixed $agent) use ($identities) {
            if (!is_array($agent)) {
                return $agent;
            }

            $position = filter_var($agent['artist'] ?? null, FILTER_VALIDATE_INT);
            [$characterID, $personID] = explode(':', $identities[$position === false ? -1 : $position - 1] ?? ':');

            return array_diff_key($agent, ['artist' => true, 'characterID' => true, 'personID' => true]) + array_filter(['characterID' => $characterID, 'personID' => $personID]);
        }, $document['agents']);

        return $document;
    }

    /**
     * The character and person of each artist of a song.
     *
     * @param Song $song
     *
     * @return string[]
     */
    public static function artistIdentities(Song $song): array
    {
        return $song->artists()
            ->with('casting')
            ->get()
            ->map(fn (MediaArtist $artist) => ($artist->casting?->character_id ?? '') . ':' . ($artist->casting?->person_id ?? ''))
            ->all();
    }

    /**
     * A catalog ID a document names.
     *
     * @param mixed $value
     *
     * @return int|null
     * @throws LyricsImportException
     */
    private static function catalogID(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        if (filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            throw new LyricsImportException(__('A singer is linked to an artist the song doesn’t have.'));
        }

        return (int) $value;
    }

    /**
     * Returns the timed words once each is known to be valid.
     *
     * @param mixed    $words
     * @param int|null $lineBeginMs
     * @param int|null $lineEndMs
     * @param int      $number
     * @param int      $wordCount
     *
     * @return array
     * @throws LyricsImportException
     */
    private static function words(mixed $words, ?int $lineBeginMs, ?int $lineEndMs, int $number, int &$wordCount): array
    {
        if (!is_array($words) || !array_is_list($words)) {
            throw new LyricsImportException(__('Line :number couldn’t be read.', ['number' => $number]));
        }

        if (!empty($words) && $lineBeginMs === null) {
            throw new LyricsImportException(__('Line :number has timed words but no start and end.', ['number' => $number]));
        }

        $validWords = [];

        foreach ($words as $word) {
            if (!is_array($word)) {
                throw new LyricsImportException(__('Line :number couldn’t be read.', ['number' => $number]));
            }

            if (++$wordCount > SongLyricsImporter::MAX_WORDS) {
                throw new LyricsImportException(__('The lyrics have more than :max timed words.', ['max' => SongLyricsImporter::MAX_WORDS]));
            }

            $text = $word['text'] ?? null;

            if (!is_string($text) || trim($text) === '' || preg_match('/[\x00-\x1F\x7F]/', $text)) {
                throw new LyricsImportException(__('A word in line :number has no text.', ['number' => $number]));
            }

            if (mb_strlen($text) > SongLyricsImporter::MAX_WORD_LENGTH) {
                throw new LyricsImportException(__('A word in line :number is longer than :max characters.', ['number' => $number, 'max' => SongLyricsImporter::MAX_WORD_LENGTH]));
            }

            [$beginMs, $endMs] = self::timeRange($word['beginMs'] ?? null, $word['endMs'] ?? null, __('A word in line :number ends before it starts.', ['number' => $number]));

            if ($beginMs === null) {
                throw new LyricsImportException(__('A word in line :number has no start and end.', ['number' => $number]));
            }

            if ($beginMs < $lineBeginMs || $endMs > $lineEndMs) {
                throw new LyricsImportException(__('A word in line :number is outside the line’s time.', ['number' => $number]));
            }

            $validWords[] = [
                'begin_ms' => $beginMs,
                'end_ms' => $endMs,
                'text' => $text,
                'is_background' => ($word['background'] ?? false) === true,
                'trailing_space' => ($word['trailingSpace'] ?? false) === true,
            ];
        }

        return $validWords;
    }

    /**
     * Returns the text of a line once it's known to fit.
     *
     * @param mixed  $text
     * @param string $emptyMessage
     *
     * @return string
     * @throws LyricsImportException
     */
    private static function text(mixed $text, string $emptyMessage): string
    {
        $text = is_string($text) ? trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text)) : '';

        if ($text === '') {
            throw new LyricsImportException($emptyMessage);
        }

        if (mb_strlen($text) > SongLyricsImporter::MAX_LINE_LENGTH) {
            throw new LyricsImportException(__('A line is longer than :max characters.', ['max' => SongLyricsImporter::MAX_LINE_LENGTH]));
        }

        return $text;
    }

    /**
     * Returns the start and end, both set or both empty, with the end after the start.
     *
     * @param mixed  $beginMs
     * @param mixed  $endMs
     * @param string $orderMessage
     *
     * @return array
     * @throws LyricsImportException
     */
    private static function timeRange(mixed $beginMs, mixed $endMs, string $orderMessage): array
    {
        if ($beginMs === null && $endMs === null) {
            return [null, null];
        }

        if (!self::isTime($beginMs) || !self::isTime($endMs)) {
            throw new LyricsImportException(__('The lyrics have a time that isn’t valid.'));
        }

        if ($endMs <= $beginMs) {
            throw new LyricsImportException($orderMessage);
        }

        return [$beginMs, $endMs];
    }

    /**
     * Whether the value is a time from the start of the song, in milliseconds.
     *
     * @param mixed $value
     *
     * @return bool
     */
    private static function isTime(mixed $value): bool
    {
        return is_int($value) && $value >= 0 && $value <= SongLyricsImporter::MAX_TIME_MS;
    }

    /**
     * Returns an offset in milliseconds when it's in range.
     *
     * @param mixed $value
     *
     * @return int|null
     * @throws LyricsImportException
     */
    private static function signedTime(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        if (!is_int($value) || abs($value) > SongLyricsImporter::MAX_TIME_MS) {
            throw new LyricsImportException(__('The lyrics have a time that isn’t valid.'));
        }

        return $value;
    }

    /**
     * Returns the length of the audio the lyrics were timed against, in milliseconds.
     *
     * @param mixed $value
     *
     * @return int|null
     * @throws LyricsImportException
     */
    private static function duration(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        if (!self::isTime($value) || $value === 0) {
            throw new LyricsImportException(__('The length of the song isn’t valid.'));
        }

        return $value;
    }
}
