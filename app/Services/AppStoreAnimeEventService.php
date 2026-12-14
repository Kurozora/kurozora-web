<?php

namespace App\Services;

use App\Enums\MediaCollection;
use App\Models\Anime;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AppStoreAnimeEventService
{
    /**
     * The locale every unlocalized storefront falls back to.
     *
     * @var string
     */
    const string PRIMARY_LOCALE = 'en-US';

    /**
     * Apple's character limits for an event's copy.
     *
     * @var array
     */
    const array COPY_LIMITS = ['name' => 30, 'short' => 50, 'long' => 120];

    /**
     * The copy of each locale. `:name` is the event's name.
     *
     * @var array
     */
    const array COPY = [
        'en-US' => [
            'short' => 'Track it from the first episode.',
            'long' => 'Add :name to your library before it starts and get a reminder when each episode airs.',
        ],
        'ja' => [
            'short' => '第1話から見逃さない。',
            'long' => ':nameを放送前にライブラリへ追加しよう。毎話の放送をリマインダーでお知らせします。',
        ],
        'pt-BR' => [
            'short' => 'Acompanhe desde o primeiro episódio.',
            'long' => 'Adicione :name à sua biblioteca antes da estreia e receba um lembrete a cada episódio.',
        ],
        'es-MX' => [
            'short' => 'Síguelo desde el primer episodio.',
            'long' => 'Agrega :name a tu biblioteca antes del estreno y recibe un recordatorio con cada episodio.',
        ],
        'es-ES' => [
            'short' => 'Síguelo desde el primer episodio.',
            'long' => 'Añade :name a tu biblioteca antes del estreno y recibe un aviso con cada episodio.',
        ],
        'ar-SA' => [
            'short' => 'تابعه من الحلقة الأولى.',
            'long' => 'أضف :name إلى مكتبتك قبل العرض الأول واحصل على تذكير عند بث كل حلقة.',
        ],
    ];

    /**
     * The words for a season or a part, in full and short, per locale.
     *
     * @var array
     */
    const array LABELS = [
        'en-US' => ['Season' => ['Season %d', 'S%d'], 'Part' => ['Part %d', 'Part %d']],
        'ja' => ['Season' => ['第%d期', '第%d期'], 'Part' => ['第%dクール', '第%dクール']],
        'pt-BR' => ['Season' => ['Temporada %d', 'T%d'], 'Part' => ['Parte %d', 'Parte %d']],
        'es-MX' => ['Season' => ['Temporada %d', 'T%d'], 'Part' => ['Parte %d', 'Parte %d']],
        'es-ES' => ['Season' => ['Temporada %d', 'T%d'], 'Part' => ['Parte %d', 'Parte %d']],
        'ar-SA' => ['Season' => ['الموسم %d', 'الموسم %d'], 'Part' => ['الجزء %d', 'الجزء %d']],
    ];

    /**
     * The words a shortened name never ends on.
     *
     * @var array
     */
    const array DANGLING_WORDS = ['a', 'an', 'and', 'as', 'at', 'for', 'from', 'in', 'is', 'my', 'of', 'on', 'or', 'the', 'to', 'with'];

    /**
     * The ranking that knows an anime's titles and franchise.
     *
     * @var AnimePremiereRanking
     */
    protected AnimePremiereRanking $ranking;

    /**
     * The renderer of the event's artwork.
     *
     * @var AppStorePremiereEventArtService
     */
    protected AppStorePremiereEventArtService $art;

    /**
     * Create a new service instance.
     *
     * @param AnimePremiereRanking $ranking
     * @param AppStorePremiereEventArtService $art
     */
    public function __construct(AnimePremiereRanking $ranking, AppStorePremiereEventArtService $art)
    {
        $this->ranking = $ranking;
        $this->art = $art;
    }

    /**
     * The locales the event copy is written in.
     *
     * @return array
     */
    public function locales(): array
    {
        return array_keys(self::COPY);
    }

    /**
     * The link that opens an anime in the app.
     *
     * @param Anime $anime
     *
     * @return string
     */
    public function deepLink(Anime $anime): string
    {
        return sprintf('kurozora://anime/%d', $anime->id);
    }

    /**
     * An anime event's name and descriptions per locale.
     *
     * @param Anime $anime
     * @param array|null $locales
     *
     * @return array
     */
    public function copies(Anime $anime, ?array $locales = null): array
    {
        $title = $this->ranking->title($anime);
        $synonyms = $anime->synonym_titles ?? [];
        $japaneseName = $this->japaneseName((string) $anime->translate('ja')?->title);
        $copies = [];

        foreach (array_intersect_key(self::COPY, array_flip($locales ?? $this->locales())) as $locale => $copy) {
            $name = $locale === 'ja' && $japaneseName !== null
                ? $japaneseName
                : $this->eventName($title, $synonyms, $locale);

            $copies[$locale] = [
                'name' => $name,
                'short' => $copy['short'],
                'long' => $this->fit(str_replace(':name', $name, $copy['long']), self::COPY_LIMITS['long']),
            ];
        }

        return $copies;
    }

    /**
     * The fullest name of an anime that fits Apple's limit in a locale.
     *
     * @param string $title
     * @param iterable $synonyms
     * @param string $locale
     *
     * @return string
     */
    public function eventName(string $title, iterable $synonyms, string $locale): string
    {
        $limit = self::COPY_LIMITS['name'];
        [$series, $label] = $this->ranking->splitTitle($title);
        $labels = $label === null ? [] : $this->localizedLabels($label, $locale);

        $names = [$locale === self::PRIMARY_LOCALE || $labels === [] ? $title : null];
        $seriesNames = collect([$series, ...$this->ranking->shortTitles($series, $synonyms)])
            ->sortByDesc(fn (string $name): int => mb_strlen($name))
            ->values()
            ->all();

        if (str_contains($series, ': ') && $labels !== []) {
            $seriesNames[] = trim(explode(': ', $series, 2)[0]);
        }

        foreach ($labels as $localizedLabel) {
            foreach ($seriesNames as $seriesName) {
                $names[] = $seriesName . ' ' . $localizedLabel;
            }
        }

        foreach (array_filter([...$names, ...$seriesNames]) as $name) {
            if (mb_strlen($name) <= $limit) {
                return $name;
            }
        }

        return $this->fit($series, $limit);
    }

    /**
     * A catalog Japanese title that fits Apple's limit and is written in Japanese.
     *
     * @param string $title
     *
     * @return string|null
     */
    public function japaneseName(string $title): ?string
    {
        $title = trim((string) preg_replace('/\s+/u', ' ', $title));

        if ($title === '' || mb_convert_encoding(mb_convert_encoding($title, 'SJIS-win', 'UTF-8'), 'UTF-8', 'SJIS-win') !== $title) {
            return null;
        }

        if (mb_strlen($title) > self::COPY_LIMITS['name']) {
            $title = trim((string) preg_replace('/\s*\b[A-Z][A-Z\'’]*(?:\s+[A-Z][A-Z\'’]*)+\b\s*/u', ' ', $title));
        }

        return $title !== '' && mb_strlen($title) <= self::COPY_LIMITS['name'] ? $title : null;
    }

    /**
     * Shorten text to a limit at a word boundary.
     *
     * @param string $text
     * @param int $limit
     *
     * @return string
     */
    public function fit(string $text, int $limit): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $cut = mb_substr($text, 0, $limit);
        $boundary = mb_strrpos($cut, ' ');
        $words = explode(' ', rtrim($boundary === false ? $cut : mb_substr($cut, 0, $boundary), ' ,.:;-'));

        while (count($words) > 1 && in_array(mb_strtolower(end($words)), self::DANGLING_WORDS, true)) {
            array_pop($words);
        }

        return rtrim(implode(' ', $words), ' ,.:;-');
    }

    /**
     * Render an anime event's card and details page.
     *
     * @param Anime $anime
     *
     * @return array The absolute paths of the card and the details page.
     */
    public function renderArt(Anime $anime): array
    {
        $disk = Storage::disk('local');
        $directory = sprintf('app-store-events/anime/%d', $anime->id);
        $poster = $this->mediaContents($anime, MediaCollection::Poster);

        if ($poster === null) {
            throw new RuntimeException(sprintf('Anime %d has no readable poster.', $anime->id));
        }

        return [
            $this->art->renderCard($this->keyArt($anime), $poster, $disk->path($directory . '/card.png')),
            $this->art->renderDetails($poster, $disk->path($directory . '/details.png')),
        ];
    }

    /**
     * A season or part label in a locale, in full and then short.
     *
     * @param string $label
     * @param string $locale
     *
     * @return array
     */
    protected function localizedLabels(string $label, string $locale): array
    {
        if (!isset(self::LABELS[$locale])) {
            return [$label];
        }

        if (trim($label) === '' || !preg_match('/^(?:Season\s+(\d+))?\s*(?:(?:Part|Cour)\s+(\d+))?$/u', trim($label), $matches)) {
            return [$label];
        }

        $labels = [];

        foreach ([0, 1] as $form) {
            $parts = [];

            if (!empty($matches[1])) {
                $parts[] = sprintf(self::LABELS[$locale]['Season'][$form], $matches[1]);
            }

            if (!empty($matches[2])) {
                $parts[] = sprintf(self::LABELS[$locale]['Part'][$form], $matches[2]);
            }

            $labels[] = implode(' ', $parts);
        }

        return array_values(array_unique(array_filter($labels)));
    }

    /**
     * The banner of an anime, or of the nearest earlier part of its franchise.
     *
     * @param Anime $anime
     *
     * @return string|null
     */
    protected function keyArt(Anime $anime): ?string
    {
        $banner = $this->mediaContents($anime, MediaCollection::Banner);

        if ($banner !== null) {
            return $banner;
        }

        foreach ($this->ranking->franchiseChains([$anime->id])[$anime->id] ?? [] as $relatedId) {
            $related = Anime::withoutGlobalScopes()->with('media')->find($relatedId);
            $banner = $related === null ? null : $this->mediaContents($related, MediaCollection::Banner);

            if ($banner !== null) {
                return $banner;
            }
        }

        return null;
    }

    /**
     * Read the first image of a media collection.
     *
     * @param Anime $anime
     * @param string $collection
     *
     * @return string|null
     */
    protected function mediaContents(Anime $anime, string $collection): ?string
    {
        $stream = $anime->getFirstMedia($collection)?->stream();
        $contents = $stream === null ? false : stream_get_contents($stream);

        return $contents === false || $contents === '' ? null : $contents;
    }
}
