<?php

namespace App\Services;

use App\Exceptions\LyricsImportException;
use App\Models\Song;
use App\Models\SongLyric;
use App\Models\SongLyricLine;
use App\Models\SongLyricWord;
use App\Models\User;
use App\Support\SongLyricsDocument;
use DOMDocument;
use DOMElement;
use DOMText;
use DOMXPath;
use Generator;
use Illuminate\Support\Facades\DB;

class SongLyricsImporter
{
    private const string NS_TT = 'http://www.w3.org/ns/ttml';
    private const string NS_TTM = 'http://www.w3.org/ns/ttml#metadata';
    private const string NS_TTP = 'http://www.w3.org/ns/ttml#parameter';
    private const string NS_ITUNES = 'http://music.apple.com/lyric-ttml-internal';
    private const string NS_XML = 'http://www.w3.org/XML/1998/namespace';

    /**
     * The largest file, in kilobytes, that can be imported.
     *
     * @var int
     */
    const int MAX_FILE_SIZE = 1024;

    /**
     * The most lines a file can hold across its lyrics, translations and pronunciations.
     *
     * @var int
     */
    const int MAX_LINES = 1500;

    /**
     * The most timed words a file can hold.
     *
     * @var int
     */
    const int MAX_WORDS = 15000;

    /**
     * The most singers a file can name.
     *
     * @var int
     */
    const int MAX_AGENTS = 50;

    /**
     * The longest line, in characters.
     *
     * @var int
     */
    const int MAX_LINE_LENGTH = 1000;

    /**
     * The longest timed word, in characters.
     *
     * @var int
     */
    const int MAX_WORD_LENGTH = 200;

    /**
     * The latest time, in milliseconds, a file can use.
     *
     * @var int
     */
    const int MAX_TIME_MS = 86400000;

    /**
     * The ways lyrics can be synced.
     *
     * @var string[]
     */
    const array TIMINGS = ['word', 'line', 'none'];

    /**
     * The kinds of singers a file can name.
     *
     * @var string[]
     */
    const array AGENT_TYPES = ['person', 'character', 'group', 'organization', 'other'];

    /**
     * The span roles holding a line's translation and pronunciation.
     *
     * @var array
     */
    const array TRACK_ROLES = ['x-translation' => 'translation', 'x-roman' => 'transliteration'];

    /**
     * The frames per second of the file being parsed.
     *
     * @var int
     */
    private int $frameRate = 30;

    /**
     * The ticks per second of the file being parsed.
     *
     * @var int
     */
    private int $tickRate = 1;

    /**
     * Returns the lyrics in the given TTML document.
     *
     * @param string      $contents
     * @param string|null $language
     *
     * @return array
     * @throws LyricsImportException
     */
    public function parse(string $contents, ?string $language = null): array
    {
        if (strlen($contents) > self::MAX_FILE_SIZE * 1024) {
            throw new LyricsImportException(__('The file must not be larger than :max kilobytes.', ['max' => self::MAX_FILE_SIZE]));
        }

        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents);

        if (!$this->isPlainUTF8Document($contents)) {
            throw new LyricsImportException(__('The file isn’t a TTML lyrics file.'));
        }

        $usesInternalErrors = libxml_use_internal_errors(true);
        $document = new DOMDocument();
        $isLoaded = $document->loadXML($contents, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($usesInternalErrors);
        $root = $document->documentElement;

        if (!$isLoaded || $document->doctype !== null || $root?->namespaceURI !== self::NS_TT || $root->localName !== 'tt') {
            throw new LyricsImportException(__('The file isn’t a TTML lyrics file.'));
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('tt', self::NS_TT);
        $xpath->registerNamespace('ttm', self::NS_TTM);
        $xpath->registerNamespace('itunes', self::NS_ITUNES);

        $body = $this->firstElement($xpath, '//tt:body');
        $language = $this->languageTag($language)
            ?? $this->languageTag($root->getAttributeNS(self::NS_XML, 'lang'))
            ?? $this->languageTag($body?->getAttributeNS(self::NS_XML, 'lang'))
            ?? throw new LyricsImportException(__('The file doesn’t say which language the lyrics are in.'));
        $this->frameRate = $this->rate($root->getAttributeNS(self::NS_TTP, 'frameRate')) ?? 30;
        $this->tickRate = $this->rate($root->getAttributeNS(self::NS_TTP, 'tickRate')) ?? $this->rate($root->getAttributeNS(self::NS_TTP, 'frameRate')) ?? 1;
        $declaredTiming = strtolower($root->getAttributeNS(self::NS_ITUNES, 'timing'));

        if ($declaredTiming !== '' && !in_array($declaredTiming, self::TIMINGS, true)) {
            throw new LyricsImportException(__('The file’s timing must be word, line, or none.'));
        }

        $wordCount = 0;
        $lines = [];
        $trackLines = [];
        $positions = [];

        foreach ($body === null ? [] : $this->paragraphs($body) as [$paragraph, $division]) {
            $this->ensureRoomForLine($lines, $trackLines);
            $lineKey = $paragraph->getAttributeNS(self::NS_ITUNES, 'key') ?: 'L' . (count($positions) + 1);

            if ($this->identifier($lineKey) === null || isset($positions[$lineKey])) {
                throw new LyricsImportException(__('The file has a line key that isn’t valid.'));
            }

            $positions[$lineKey] = count($positions) + 1;
            $lines[] = [
                'kind' => 'original',
                'language' => $language,
                'line_key' => $lineKey,
                'position' => $positions[$lineKey],
                'begin_ms' => $this->milliseconds($paragraph->getAttribute('begin')),
                'end_ms' => $this->milliseconds($paragraph->getAttribute('end')),
                'agent' => $this->identifier($paragraph->getAttributeNS(self::NS_TTM, 'agent') ?: $division?->getAttributeNS(self::NS_TTM, 'agent')),
                'song_part' => $this->songPart($division?->getAttributeNS(self::NS_ITUNES, 'songPart') ?: $division?->getAttributeNS(self::NS_ITUNES, 'song-part')),
                'text' => $this->lineText($this->visibleText($paragraph)),
                'words' => $this->words($paragraph, $wordCount),
            ];

            foreach ($this->inlineTracks($paragraph, $language) as [$kind, $trackLanguage, $text]) {
                if ($text !== '') {
                    $this->addTrackLine($lines, $trackLines, $kind, $trackLanguage, $lineKey, $positions[$lineKey], $text);
                }
            }
        }

        if (empty($lines)) {
            throw new LyricsImportException(__('The file has no lyrics.'));
        }

        foreach (['translation', 'transliteration'] as $kind) {
            foreach ($xpath->query('//itunes:' . $kind) as $track) {
                $trackLanguage = $this->languageTag($track->getAttributeNS(self::NS_XML, 'lang'))
                    ?? throw new LyricsImportException(__('A translation or pronunciation in the file doesn’t say which language it’s in.'));

                foreach ($xpath->query('itunes:text', $track) as $text) {
                    $lineKey = $text->getAttribute('for');

                    if (isset($positions[$lineKey])) {
                        $words = $kind === 'transliteration' ? $this->words($text, $wordCount) : [];
                        $this->addTrackLine($lines, $trackLines, $kind, $trackLanguage, $lineKey, $positions[$lineKey], $this->visibleText($text), $words);
                    }
                }
            }
        }

        $hasTimedWords = collect($lines)->contains(fn (array $line) => !empty($line['words']));
        $hasTimedLines = collect($lines)->contains(fn (array $line) => $line['begin_ms'] !== null);

        return [
            'language' => $language,
            'timing' => $declaredTiming ?: ($hasTimedWords ? 'word' : ($hasTimedLines ? 'line' : 'none')),
            'leading_silence_ms' => $this->milliseconds($this->firstElement($xpath, '//itunes:iTunesMetadata')?->getAttribute('leadingSilence'), true),
            'lyric_offset_ms' => $this->milliseconds($this->firstElement($xpath, '//itunes:audio')?->getAttribute('lyricOffset'), true),
            'duration_ms' => $this->milliseconds($body?->getAttribute('dur')),
            'agents' => $this->agents($xpath),
            'lines' => array_merge($lines, array_values($trackLines)),
        ];
    }

    /**
     * Returns the lyrics in a TTML, LRC, SRT, ASS or SSA file.
     *
     * @param string      $contents
     * @param string      $fileName
     * @param string|null $language
     *
     * @return array
     * @throws LyricsImportException
     */
    public function parseFile(string $contents, string $fileName, ?string $language = null): array
    {
        return match (strtolower(pathinfo($fileName, PATHINFO_EXTENSION))) {
            'lrc' => $this->parseLRC($contents, $language),
            'srt' => $this->parseSRT($contents, $language),
            'ass', 'ssa' => $this->parseASS($contents, $language),
            default => $this->parse($contents, $language),
        };
    }

    /**
     * Whether lyrics in a file of the given name need their language picked.
     *
     * @param string $fileName
     *
     * @return bool
     */
    public static function needsLanguage(string $fileName): bool
    {
        return in_array(strtolower(pathinfo($fileName, PATHINFO_EXTENSION)), ['lrc', 'srt', 'ass', 'ssa'], true);
    }

    /**
     * Returns the lyrics in the given SRT subtitles.
     *
     * @param string      $contents
     * @param string|null $language
     *
     * @return array
     * @throws LyricsImportException
     */
    public function parseSRT(string $contents, ?string $language): array
    {
        $contents = $this->subtitleText($contents, __('The file isn’t an SRT subtitle file.'));
        $language = self::languageTag($language)
            ?? throw new LyricsImportException(__('Pick the language the lyrics are in.'));
        $cues = [];

        foreach (preg_split('/(?:\r\n|\r|\n)[ \t]*(?:\r\n|\r|\n)/', trim($contents)) as $block) {
            $rows = preg_split('/\r\n|\r|\n/', trim($block));
            $timeIndex = collect($rows)->search(fn (string $row) => preg_match('/-->/', $row) === 1);

            if ($timeIndex === false || !preg_match('/^\s*(\d{1,2}:\d{2}:\d{2}[,.]\d{1,3})\s*-->\s*(\d{1,2}:\d{2}:\d{2}[,.]\d{1,3})/', $rows[$timeIndex], $matches)) {
                continue;
            }

            $text = $this->subtitleLineText(implode(' ', array_slice($rows, $timeIndex + 1)));
            $beginMs = $this->clockMilliseconds($matches[1]);
            $endMs = $this->clockMilliseconds($matches[2]);

            if ($text === '' || $endMs <= $beginMs) {
                continue;
            }

            if (count($cues) >= self::MAX_LINES) {
                throw new LyricsImportException(__('The file has more than :max lines.', ['max' => self::MAX_LINES]));
            }

            $cues[] = ['begin_ms' => $beginMs, 'end_ms' => $endMs, 'text' => $this->lineText($text), 'agent' => null, 'words' => []];
        }

        return $this->subtitleLyrics($cues, $language, []);
    }

    /**
     * Returns the lyrics in the given ASS or SSA subtitles, with karaoke tags as word timing.
     *
     * @param string      $contents
     * @param string|null $language
     *
     * @return array
     * @throws LyricsImportException
     */
    public function parseASS(string $contents, ?string $language): array
    {
        $contents = $this->subtitleText($contents, __('The file isn’t an ASS or SSA subtitle file.'));
        $language = self::languageTag($language)
            ?? throw new LyricsImportException(__('Pick the language the lyrics are in.'));
        $section = '';
        $fields = ['layer', 'start', 'end', 'style', 'name', 'marginl', 'marginr', 'marginv', 'effect', 'text'];
        $events = [];

        foreach (preg_split('/\r\n|\r|\n/', $contents) as $row) {
            $row = trim($row);

            if (preg_match('/^\[(.+)]$/', $row, $matches)) {
                $section = strtolower(trim($matches[1]));
                continue;
            }

            if ($section !== 'events') {
                continue;
            }

            if (preg_match('/^Format\s*:\s*(.*)$/i', $row, $matches)) {
                $fields = array_map(fn (string $field) => strtolower(trim($field)), explode(',', $matches[1]));
                continue;
            }

            if (!preg_match('/^Dialogue\s*:\s*(.*)$/i', $row, $matches) || !in_array('text', $fields, true)) {
                continue;
            }

            $values = explode(',', $matches[1], count($fields));

            if (count($values) < count($fields)) {
                continue;
            }

            $event = array_combine($fields, $values);
            $effect = strtolower(trim($event['effect'] ?? ''));

            if (str_starts_with($effect, 'template') || str_starts_with($effect, 'code') || $effect === 'fx') {
                continue;
            }

            $beginMs = $this->clockMilliseconds(trim($event['start'] ?? ''));
            $endMs = $this->clockMilliseconds(trim($event['end'] ?? ''));

            if ($endMs <= $beginMs) {
                continue;
            }

            if (count($events) >= self::MAX_LINES * 4) {
                throw new LyricsImportException(__('The file has more than :max lines.', ['max' => self::MAX_LINES]));
            }

            $events[] = [
                'begin_ms' => $beginMs,
                'end_ms' => $endMs,
                'style' => trim($event['style'] ?? ''),
                'name' => trim(preg_replace('/\s+/u', ' ', $event['name'] ?? $event['actor'] ?? '')),
                'text' => $event['text'],
            ];
        }

        // The busiest karaoke style holds the lyrics.
        $style = collect($events)
            ->groupBy('style')
            ->sortByDesc(fn ($styleEvents) => ($styleEvents->contains(fn (array $event) => preg_match('/\\\\(?:kf|ko|k|K)\d/', $event['text']) === 1) ? self::MAX_LINES * 4 : 0) + $styleEvents->count())
            ->keys()
            ->first();
        $agents = [];
        $cues = [];
        $wordCount = 0;

        foreach (collect($events)->where('style', $style) as $event) {
            [$text, $words] = $this->karaokeWords($event['text'], $event['begin_ms'], $event['end_ms'], $wordCount);

            if ($text === '') {
                continue;
            }

            if (count($cues) >= self::MAX_LINES) {
                throw new LyricsImportException(__('The file has more than :max lines.', ['max' => self::MAX_LINES]));
            }

            $agent = null;
            $agentName = mb_substr($event['name'], 0, SongLyricsDocument::MAX_AGENT_NAME_LENGTH);

            if ($agentName !== '') {
                $agent = collect($agents)->firstWhere('name', $agentName)['key'] ?? null;

                if ($agent === null) {
                    if (count($agents) >= self::MAX_AGENTS) {
                        throw new LyricsImportException(__('The file names more than :max singers.', ['max' => self::MAX_AGENTS]));
                    }

                    $agent = 'v' . (count($agents) + 1);
                    $agents[] = ['key' => $agent, 'type' => 'person', 'name' => $agentName];
                }
            }

            $cues[] = ['begin_ms' => $event['begin_ms'], 'end_ms' => $event['end_ms'], 'text' => $this->lineText($text), 'agent' => $agent, 'words' => $words];
        }

        return $this->subtitleLyrics($cues, $language, $agents);
    }

    /**
     * Returns a subtitle file's text once it's known to be readable.
     *
     * @param string $contents
     * @param string $unreadableMessage
     *
     * @return string
     * @throws LyricsImportException
     */
    private function subtitleText(string $contents, string $unreadableMessage): string
    {
        if (strlen($contents) > self::MAX_FILE_SIZE * 1024) {
            throw new LyricsImportException(__('The file must not be larger than :max kilobytes.', ['max' => self::MAX_FILE_SIZE]));
        }

        if (str_starts_with($contents, "\xFF\xFE") || str_starts_with($contents, "\xFE\xFF")) {
            $contents = mb_convert_encoding(substr($contents, 2), 'UTF-8', str_starts_with($contents, "\xFF\xFE") ? 'UTF-16LE' : 'UTF-16BE');
        }

        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents);

        if (trim($contents) === '' || str_contains($contents, "\0") || !mb_check_encoding($contents, 'UTF-8')) {
            throw new LyricsImportException($unreadableMessage);
        }

        return $contents;
    }

    /**
     * Returns a subtitle line's visible text without formatting.
     *
     * @param string $text
     *
     * @return string
     */
    private function subtitleLineText(string $text): string
    {
        $text = preg_replace('/\{[^}]*}/', '', $text);
        $text = str_replace(['\\N', '\\n', '\\h'], ' ', $text);
        $text = strip_tags($text);

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    /**
     * Returns the text of an ASS line and the words its karaoke tags time.
     *
     * @param string $text
     * @param int    $beginMs
     * @param int    $endMs
     * @param int    $wordCount
     *
     * @return array
     * @throws LyricsImportException
     */
    private function karaokeWords(string $text, int $beginMs, int $endMs, int &$wordCount): array
    {
        $parts = preg_split('/(\{[^}]*})/', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $syllables = [];
        $hasUntimedText = false;
        $cursorMs = $beginMs;

        foreach ($parts as $part) {
            if (str_starts_with($part, '{')) {
                preg_match_all('/\\\\(?:kf|ko|k|K)(\d+)/', $part, $matches);

                foreach ($matches[1] as $centiseconds) {
                    $syllables[] = ['begin_ms' => $cursorMs, 'end_ms' => $cursorMs + (int) $centiseconds * 10, 'text' => ''];
                    $cursorMs += (int) $centiseconds * 10;
                }

                continue;
            }

            $visible = str_replace(['\\N', '\\n', '\\h'], ' ', $part);

            if (empty($syllables)) {
                $hasUntimedText = $hasUntimedText || trim($visible) !== '';
                continue;
            }

            $syllables[count($syllables) - 1]['text'] .= $visible;
        }

        $plainText = $this->subtitleLineText($text);

        if (empty($syllables) || $hasUntimedText) {
            return [$plainText, []];
        }

        $words = [];

        foreach ($syllables as $syllable) {
            $wordText = trim($syllable['text']);

            if (!empty($words) && preg_match('/^\s/u', $syllable['text'])) {
                $words[count($words) - 1]['trailing_space'] = true;
            }

            if ($wordText === '' || $syllable['begin_ms'] >= $endMs) {
                continue;
            }

            if (++$wordCount > self::MAX_WORDS) {
                throw new LyricsImportException(__('The file has more than :max timed words.', ['max' => self::MAX_WORDS]));
            }

            if (mb_strlen($wordText) > self::MAX_WORD_LENGTH) {
                throw new LyricsImportException(__('A word in the file is longer than :max characters.', ['max' => self::MAX_WORD_LENGTH]));
            }

            $words[] = [
                'begin_ms' => $syllable['begin_ms'],
                'end_ms' => max($syllable['begin_ms'] + 1, min($syllable['end_ms'], $endMs)),
                'text' => $wordText,
                'is_background' => false,
                'trailing_space' => preg_match('/\s$/u', $syllable['text']) === 1,
            ];
        }

        return [$plainText, $words];
    }

    /**
     * Converts a subtitle time of hours, minutes, seconds and a fraction to milliseconds.
     *
     * @param string $value
     *
     * @return int
     * @throws LyricsImportException
     */
    private function clockMilliseconds(string $value): int
    {
        if (!preg_match('/^(\d{1,2}):(\d{1,2}):(\d{1,2})(?:[.,](\d{1,3}))?$/', $value, $matches)) {
            throw new LyricsImportException(__('The file has a time that isn’t valid.'));
        }

        $fraction = $matches[4] ?? '';

        return (((int) $matches[1] * 60 + (int) $matches[2]) * 60 + (int) $matches[3]) * 1000 + ($fraction === '' ? 0 : (int) round((int) $fraction * 10 ** (3 - strlen($fraction))));
    }

    /**
     * Returns subtitle lines as lyrics, in order of their start.
     *
     * @param array  $cues
     * @param string $language
     * @param array  $agents
     *
     * @return array
     * @throws LyricsImportException
     */
    private function subtitleLyrics(array $cues, string $language, array $agents): array
    {
        if (empty($cues)) {
            throw new LyricsImportException(__('The file has no timed lyrics.'));
        }

        usort($cues, fn (array $first, array $second) => $first['begin_ms'] <=> $second['begin_ms']);
        $lines = [];

        foreach ($cues as $cue) {
            $lines[] = [
                'kind' => 'original',
                'language' => $language,
                'line_key' => 'L' . (count($lines) + 1),
                'position' => count($lines) + 1,
                'begin_ms' => $cue['begin_ms'],
                'end_ms' => $cue['end_ms'],
                'agent' => $cue['agent'],
                'song_part' => null,
                'text' => $cue['text'],
                'words' => $cue['words'],
            ];
        }

        return [
            'language' => $language,
            'timing' => collect($lines)->contains(fn (array $line) => !empty($line['words'])) ? 'word' : 'line',
            'leading_silence_ms' => null,
            'lyric_offset_ms' => null,
            'duration_ms' => null,
            'agents' => $agents,
            'lines' => $lines,
        ];
    }

    /**
     * Returns the lyrics in the given LRC document.
     *
     * @param string      $contents
     * @param string|null $language
     *
     * @return array
     * @throws LyricsImportException
     */
    public function parseLRC(string $contents, ?string $language): array
    {
        if (strlen($contents) > self::MAX_FILE_SIZE * 1024) {
            throw new LyricsImportException(__('The file must not be larger than :max kilobytes.', ['max' => self::MAX_FILE_SIZE]));
        }

        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents);

        if (trim($contents) === '' || str_contains($contents, "\0") || !mb_check_encoding($contents, 'UTF-8')) {
            throw new LyricsImportException(__('The file isn’t an LRC lyrics file.'));
        }

        $language = self::languageTag($language)
            ?? throw new LyricsImportException(__('Pick the language the lyrics are in.'));
        $offsetMs = 0;
        $lengthMs = null;
        $cues = [];

        foreach (preg_split('/\r\n|\r|\n/', $contents) as $row) {
            if (preg_match('/^\s*\[(offset|length)\s*:\s*([^\]]*)\]\s*$/i', $row, $matches)) {
                if (strtolower($matches[1]) === 'offset' && preg_match('/^[+-]?\d{1,9}$/', trim($matches[2]))) {
                    $offsetMs = (int) trim($matches[2]);
                } else if (strtolower($matches[1]) === 'length') {
                    $lengthMs = $this->lrcMilliseconds(trim($matches[2]));
                }

                continue;
            }

            if (!preg_match('/^\s*((?:\[\d{1,3}:\d{1,2}(?:[.:]\d{1,3})?\]\s*)+)(.*)$/', $row, $matches)) {
                continue;
            }

            preg_match_all('/\[(\d{1,3}:\d{1,2}(?:[.:]\d{1,3})?)\]/', $matches[1], $times);

            foreach ($times[1] as $time) {
                $cues[] = ['time' => max(0, $this->lrcMilliseconds($time) - $offsetMs), 'text' => $matches[2]];
            }

            if (count($cues) > self::MAX_LINES * 2) {
                throw new LyricsImportException(__('The file has more than :max lines.', ['max' => self::MAX_LINES]));
            }
        }

        usort($cues, fn (array $first, array $second) => $first['time'] <=> $second['time']);
        $lines = [];
        $wordCount = 0;

        foreach ($cues as $index => $cue) {
            [$text, $words] = $this->lrcWords($cue['text'], $offsetMs, $wordCount);

            if ($text === '') {
                continue;
            }

            if (count($lines) >= self::MAX_LINES) {
                throw new LyricsImportException(__('The file has more than :max lines.', ['max' => self::MAX_LINES]));
            }

            $beginMs = $cue['time'];
            $nextTime = collect(array_slice($cues, $index + 1))->first(fn (array $nextCue) => $nextCue['time'] > $beginMs)['time'] ?? null;
            $lastWordTime = empty($words) ? null : $words[count($words) - 1]['end_ms'];
            $endMs = $lastWordTime > $beginMs
                ? min($lastWordTime, $nextTime ?? $lastWordTime)
                : ($nextTime ?? ($lengthMs > $beginMs ? min($lengthMs, $beginMs + 5000) : $beginMs + 5000));
            $words = array_values(array_filter(array_map(fn (array $word) => [
                'begin_ms' => max($word['begin_ms'], $beginMs),
                'end_ms' => min($word['end_ms'] ?? $endMs, $endMs),
            ] + $word, $words), fn (array $word) => $word['end_ms'] > $word['begin_ms']));
            $lines[] = [
                'kind' => 'original',
                'language' => $language,
                'line_key' => 'L' . (count($lines) + 1),
                'position' => count($lines) + 1,
                'begin_ms' => $beginMs,
                'end_ms' => $endMs,
                'agent' => null,
                'song_part' => null,
                'text' => $this->lineText($text),
                'words' => $words,
            ];
        }

        if (empty($lines)) {
            throw new LyricsImportException(__('The file has no timed lyrics.'));
        }

        return [
            'language' => $language,
            'timing' => collect($lines)->contains(fn (array $line) => !empty($line['words'])) ? 'word' : 'line',
            'leading_silence_ms' => null,
            'lyric_offset_ms' => null,
            'duration_ms' => $lengthMs ?: null,
            'agents' => [],
            'lines' => $lines,
        ];
    }

    /**
     * Returns the text of an LRC line and its timed words.
     *
     * @param string $text
     * @param int    $offsetMs
     * @param int    $wordCount
     *
     * @return array
     * @throws LyricsImportException
     */
    private function lrcWords(string $text, int $offsetMs, int &$wordCount): array
    {
        $pattern = '/<(\d{1,3}:\d{1,2}(?:[.:]\d{1,3})?)>/';
        $plainText = trim(preg_replace('/\s+/u', ' ', preg_replace($pattern, '', $text)));
        $pieces = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE);

        if (count($pieces) < 3 || trim($pieces[0]) !== '') {
            return [$plainText, []];
        }

        $words = [];

        for ($index = 1; $index < count($pieces); $index += 2) {
            $wordText = $pieces[$index + 1] ?? '';
            $beginMs = max(0, $this->lrcMilliseconds($pieces[$index]) - $offsetMs);

            if (!empty($words) && $words[count($words) - 1]['end_ms'] === null) {
                $words[count($words) - 1]['end_ms'] = $beginMs;
            }

            if (trim($wordText) === '') {
                continue;
            }

            if (++$wordCount > self::MAX_WORDS) {
                throw new LyricsImportException(__('The file has more than :max timed words.', ['max' => self::MAX_WORDS]));
            }

            if (mb_strlen(trim($wordText)) > self::MAX_WORD_LENGTH) {
                throw new LyricsImportException(__('A word in the file is longer than :max characters.', ['max' => self::MAX_WORD_LENGTH]));
            }

            $words[] = [
                'begin_ms' => $beginMs,
                'end_ms' => null,
                'text' => trim($wordText),
                'is_background' => false,
                'trailing_space' => preg_match('/\s$/u', $wordText) === 1,
            ];
        }

        return [$plainText, $words];
    }

    /**
     * Converts an LRC time of minutes, seconds and a fraction to milliseconds.
     *
     * @param string $value
     *
     * @return int
     * @throws LyricsImportException
     */
    private function lrcMilliseconds(string $value): int
    {
        if (!preg_match('/^(\d{1,3}):(\d{1,2})(?:[.:](\d{1,3}))?$/', $value, $matches)) {
            throw new LyricsImportException(__('The file has a time that isn’t valid.'));
        }

        $fraction = $matches[3] ?? '';

        return ((int) $matches[1] * 60 + (int) $matches[2]) * 1000 + ($fraction === '' ? 0 : (int) round((int) $fraction * 10 ** (3 - strlen($fraction))));
    }

    /**
     * Saves the lyrics from Apple Music as the song's shown lyrics in their language.
     *
     * @param Song  $song
     * @param array $lyrics
     *
     * @return SongLyric
     */
    public function import(Song $song, array $lyrics): SongLyric
    {
        return DB::transaction(function () use ($song, $lyrics) {
            $lyric = SongLyric::withTrashed()
                ->where('song_id', '=', $song->id)
                ->where('source', '=', 'apple')
                ->where('language', '=', $lyrics['language'])
                ->lockForUpdate()
                ->first();

            if ($lyric === null) {
                $lyric = SongLyric::create($this->attributes($lyrics, 'approved') + [
                    'song_id' => $song->id,
                    'source' => 'apple',
                    'language' => $lyrics['language'],
                ]);
            } else {
                $lineIDs = SongLyricLine::where('song_lyric_id', '=', $lyric->id)->pluck('id');
                SongLyricWord::whereIn('song_lyric_line_id', $lineIDs)->delete();
                SongLyricLine::whereIn('id', $lineIDs)->delete();

                if ($lyric->trashed()) {
                    $lyric->restore();
                }

                $lyric->update($this->attributes($lyrics, 'approved'));
            }

            $this->insertLines($lyric, $lyrics['lines']);

            return $lyric;
        });
    }

    /**
     * Saves the lyrics someone uploaded as a hidden copy their contribution shows once it applies.
     *
     * @param Song  $song
     * @param array $lyrics
     * @param User  $author
     *
     * @return SongLyric
     */
    public function stage(Song $song, array $lyrics, User $author): SongLyric
    {
        return DB::transaction(function () use ($song, $lyrics, $author) {
            $lyric = SongLyric::create($this->attributes($lyrics, 'pending') + [
                'song_id' => $song->id,
                'source' => 'user',
                'language' => $lyrics['language'],
                'submitted_by' => $author->id,
            ]);
            $this->insertLines($lyric, $lyrics['lines']);

            return $lyric;
        });
    }

    /**
     * The lyrics' own columns.
     *
     * @param array  $lyrics
     * @param string $status
     *
     * @return array
     */
    private function attributes(array $lyrics, string $status): array
    {
        return [
            'timing' => $lyrics['timing'],
            'leading_silence_ms' => $lyrics['leading_silence_ms'],
            'lyric_offset_ms' => $lyrics['lyric_offset_ms'],
            'duration_ms' => $lyrics['duration_ms'],
            'agents' => $lyrics['agents'],
            'status' => $status,
        ];
    }

    /**
     * Saves the lines and their words for the lyrics.
     *
     * @param SongLyric $lyric
     * @param array     $lines
     *
     * @return void
     */
    private function insertLines(SongLyric $lyric, array $lines): void
    {
        $words = [];
        $now = now();

        foreach ($lines as $line) {
            $lineID = $lyric->lines()->create(array_diff_key($line, ['words' => true]))->id;

            foreach ($line['words'] as $position => $word) {
                $words[] = $word + [
                    'song_lyric_line_id' => $lineID,
                    'position' => $position,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($words, 1000) as $chunk) {
            SongLyricWord::insert($chunk);
        }
    }

    /**
     * Returns each paragraph under the element with the division it sits in.
     *
     * @param DOMElement      $parent
     * @param DOMElement|null $division
     *
     * @return Generator
     */
    private function paragraphs(DOMElement $parent, ?DOMElement $division = null): Generator
    {
        foreach ($parent->childNodes as $node) {
            if (!$node instanceof DOMElement || $node->namespaceURI !== self::NS_TT) {
                continue;
            }

            if ($node->localName === 'p') {
                yield [$node, $division];
            } else if ($node->localName === 'div') {
                yield from $this->paragraphs($node, $node);
            }
        }
    }

    /**
     * Returns the timed words in a paragraph or pronunciation line.
     *
     * @param DOMElement $container
     * @param int        $wordCount
     * @param bool       $isBackground
     *
     * @return array
     * @throws LyricsImportException
     */
    private function words(DOMElement $container, int &$wordCount, bool $isBackground = false): array
    {
        $words = [];

        foreach ($container->childNodes as $node) {
            if ($this->isSpan($node)) {
                $role = $node->getAttributeNS(self::NS_TTM, 'role');

                if ($role === 'x-bg') {
                    array_push($words, ...$this->words($node, $wordCount, true));
                    continue;
                }

                if (isset(self::TRACK_ROLES[$role])) {
                    continue;
                }

                if (++$wordCount > self::MAX_WORDS) {
                    throw new LyricsImportException(__('The file has more than :max timed words.', ['max' => self::MAX_WORDS]));
                }

                if (mb_strlen($node->textContent) > self::MAX_WORD_LENGTH) {
                    throw new LyricsImportException(__('A word in the file is longer than :max characters.', ['max' => self::MAX_WORD_LENGTH]));
                }

                $words[] = [
                    'begin_ms' => $this->milliseconds($node->getAttribute('begin')) ?? 0,
                    'end_ms' => $this->milliseconds($node->getAttribute('end')) ?? 0,
                    'text' => $node->textContent,
                    'is_background' => $isBackground,
                    'trailing_space' => false,
                ];
            } else if ($node instanceof DOMText && $node->wholeText !== '' && trim($node->wholeText) === '' && !empty($words)) {
                $words[count($words) - 1]['trailing_space'] = true;
            }
        }

        return $words;
    }

    /**
     * Returns the translations and pronunciations written inside a paragraph.
     *
     * @param DOMElement $paragraph
     * @param string     $language
     *
     * @return array
     */
    private function inlineTracks(DOMElement $paragraph, string $language): array
    {
        $texts = [];
        $containers = [$paragraph];

        while ($container = array_shift($containers)) {
            foreach ($container->childNodes as $node) {
                if (!$this->isSpan($node)) {
                    continue;
                }

                $role = $node->getAttributeNS(self::NS_TTM, 'role');

                if ($role === 'x-bg') {
                    $containers[] = $node;
                } else if (isset(self::TRACK_ROLES[$role])) {
                    $kind = self::TRACK_ROLES[$role];
                    $trackLanguage = $this->languageTag($node->getAttributeNS(self::NS_XML, 'lang'))
                        ?? ($kind === 'translation' ? 'und' : explode('-', $language)[0] . '-Latn');
                    $texts[$kind . '|' . $trackLanguage][] = trim($this->visibleText($node));
                }
            }
        }

        return collect($texts)
            ->map(fn (array $pieces, string $track) => [...explode('|', $track), implode(' ', array_filter($pieces, 'strlen'))])
            ->values()
            ->all();
    }

    /**
     * Adds a translation or pronunciation line unless the track already has one for the line.
     *
     * @param array  $lines
     * @param array  $trackLines
     * @param string $kind
     * @param string $language
     * @param string $lineKey
     * @param int    $position
     * @param string $text
     * @param array  $words
     *
     * @return void
     * @throws LyricsImportException
     */
    private function addTrackLine(array $lines, array &$trackLines, string $kind, string $language, string $lineKey, int $position, string $text, array $words = []): void
    {
        $trackKey = $kind . '|' . $language . '|' . $lineKey;

        if (isset($trackLines[$trackKey])) {
            return;
        }

        $this->ensureRoomForLine($lines, $trackLines);
        $trackLines[$trackKey] = [
            'kind' => $kind,
            'language' => $language,
            'line_key' => $lineKey,
            'position' => $position,
            'begin_ms' => null,
            'end_ms' => null,
            'agent' => null,
            'song_part' => null,
            'text' => $this->lineText($text),
            'words' => $words,
        ];
    }

    /**
     * Returns the text of the element without its translations and pronunciations.
     *
     * @param DOMElement $element
     *
     * @return string
     */
    private function visibleText(DOMElement $element): string
    {
        $text = '';

        foreach ($element->childNodes as $node) {
            if ($node instanceof DOMText) {
                $text .= $node->data;
            } else if ($node instanceof DOMElement && !($this->isSpan($node) && isset(self::TRACK_ROLES[$node->getAttributeNS(self::NS_TTM, 'role')]))) {
                $text .= $this->visibleText($node);
            }
        }

        return $text;
    }

    /**
     * Whether the node is a TTML span.
     *
     * @param mixed $node
     *
     * @return bool
     */
    private function isSpan(mixed $node): bool
    {
        return $node instanceof DOMElement && $node->localName === 'span' && $node->namespaceURI === self::NS_TT;
    }

    /**
     * Returns the singers the file names.
     *
     * @param DOMXPath $xpath
     *
     * @return array
     * @throws LyricsImportException
     */
    private function agents(DOMXPath $xpath): array
    {
        $agents = [];

        foreach ($xpath->query('//ttm:agent') as $agent) {
            $key = $this->identifier($agent->getAttributeNS(self::NS_XML, 'id'));

            if ($key === null) {
                continue;
            }

            if (count($agents) >= self::MAX_AGENTS) {
                throw new LyricsImportException(__('The file names more than :max singers.', ['max' => self::MAX_AGENTS]));
            }

            $name = trim(preg_replace('/\s+/u', ' ', (string) $xpath->query('ttm:name', $agent)->item(0)?->textContent));
            $agents[] = [
                'key' => $key,
                'type' => in_array($agent->getAttribute('type'), self::AGENT_TYPES, true) ? $agent->getAttribute('type') : 'person',
            ] + ($name === '' ? [] : ['name' => mb_substr($name, 0, SongLyricsDocument::MAX_AGENT_NAME_LENGTH)]);
        }

        return $agents;
    }

    /**
     * Whether the document is UTF-8 text without a document type.
     *
     * @param string $contents
     *
     * @return bool
     */
    private function isPlainUTF8Document(string $contents): bool
    {
        if (trim($contents) === '' || str_contains($contents, "\0") || !mb_check_encoding($contents, 'UTF-8')) {
            return false;
        }

        if (stripos($contents, '<!DOCTYPE') !== false || stripos($contents, '<!ENTITY') !== false) {
            return false;
        }

        if (!str_starts_with($contents, '<?xml')) {
            return true;
        }

        $declaration = strtolower((string) strstr($contents, '?>', true));
        $declaresUTF8 = preg_match('/encoding\s*=\s*["\x27]utf-8["\x27]/', $declaration) === 1;

        return $declaresUTF8 || !str_contains($declaration, 'encoding');
    }

    /**
     * Ensures one more line fits in the file's limit.
     *
     * @param array $lines
     * @param array $trackLines
     *
     * @return void
     * @throws LyricsImportException
     */
    private function ensureRoomForLine(array $lines, array $trackLines): void
    {
        if (count($lines) + count($trackLines) >= self::MAX_LINES) {
            throw new LyricsImportException(__('The file has more than :max lines.', ['max' => self::MAX_LINES]));
        }
    }

    /**
     * Returns the line's text once it's known to fit.
     *
     * @param string $text
     *
     * @return string
     * @throws LyricsImportException
     */
    private function lineText(string $text): string
    {
        if (mb_strlen($text) > self::MAX_LINE_LENGTH) {
            throw new LyricsImportException(__('A line in the file is longer than :max characters.', ['max' => self::MAX_LINE_LENGTH]));
        }

        return $text;
    }

    /**
     * Returns the language tag when it's well formed.
     *
     * @param string|null $value
     *
     * @return string|null
     */
    public static function languageTag(?string $value): ?string
    {
        return preg_match('/^[A-Za-z]{2,3}(?:-[A-Za-z0-9]{2,8}){0,3}$/', (string) $value) && strlen($value) <= 16 ? $value : null;
    }

    /**
     * Returns the line or singer key when it's well formed.
     *
     * @param string|null $value
     *
     * @return string|null
     */
    public static function identifier(?string $value): ?string
    {
        return preg_match('/^[A-Za-z0-9_.-]{1,16}$/', (string) $value) ? $value : null;
    }

    /**
     * Returns the song part when it's well formed.
     *
     * @param string|null $value
     *
     * @return string|null
     */
    public static function songPart(?string $value): ?string
    {
        return preg_match('/^[A-Za-z0-9 _-]{1,32}$/', (string) $value) ? $value : null;
    }

    /**
     * Returns the frame or tick rate when it's a whole number in range.
     *
     * @param string|null $value
     *
     * @return int|null
     */
    private function rate(?string $value): ?int
    {
        return preg_match('/^[1-9]\d{0,8}$/', trim((string) $value)) ? (int) $value : null;
    }

    /**
     * Converts a TTML time to milliseconds.
     *
     * @param string|null $value
     * @param bool        $isSigned
     *
     * @return int|null
     * @throws LyricsImportException
     */
    private function milliseconds(?string $value, bool $isSigned = false): ?int
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $sign = $isSigned && str_starts_with($value, '-') ? -1 : 1;
        $value = $sign === -1 ? substr($value, 1) : $value;

        if (preg_match('/^(\d{1,9}(?:\.\d{1,9})?)(h|ms|m|s|f|t)$/', $value, $matches)) {
            $seconds = (float) $matches[1] * match ($matches[2]) {
                'h' => 3600,
                'm' => 60,
                's' => 1,
                'ms' => 0.001,
                'f' => 1 / $this->frameRate,
                't' => 1 / $this->tickRate,
            };
        } else if (preg_match('/^\d{1,6}(?::\d{1,6}){0,3}(?:\.\d{1,9})?$/', $value)) {
            $parts = explode(':', $value);
            $frames = count($parts) === 4 ? (float) array_pop($parts) : 0.0;
            $seconds = $frames / $this->frameRate;
            $wholeSeconds = 0.0;

            foreach ($parts as $part) {
                $wholeSeconds = $wholeSeconds * 60 + (float) $part;
            }

            $seconds += $wholeSeconds;
        } else {
            throw new LyricsImportException(__('The file has a time that isn’t valid.'));
        }

        $milliseconds = (int) round($seconds * 1000);

        if ($milliseconds > self::MAX_TIME_MS) {
            throw new LyricsImportException(__('The file has a time that isn’t valid.'));
        }

        return $sign * $milliseconds;
    }

    /**
     * Returns the first element the query finds.
     *
     * @param DOMXPath $xpath
     * @param string   $query
     *
     * @return DOMElement|null
     */
    private function firstElement(DOMXPath $xpath, string $query): ?DOMElement
    {
        $element = $xpath->query($query)->item(0);

        return $element instanceof DOMElement ? $element : null;
    }
}
