<?php

namespace App\Support;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GifDimensions
{
    /**
     * The most GIFs whose size is read at once.
     *
     * @var int
     */
    const int MAX_READS = 24;

    /**
     * Adds the width and height to the GIFs that don't have them yet.
     *
     * @param array $gifs
     *
     * @return array
     */
    public static function addTo(array $gifs): array
    {
        $urls = collect($gifs)
            ->filter(fn (array $gif) => empty($gif['width']) || empty($gif['height']))
            ->pluck('url')
            ->filter(fn (string $url) => in_array(parse_url($url, PHP_URL_HOST), GifProxyUrl::ALLOWED_HOSTS, true))
            ->unique()
            ->values();

        $dimensions = $urls->isEmpty() ? [] : self::of($urls->all());

        return array_map(fn (array $gif) => [
            ...$gif,
            'width' => $gif['width'] ?? $dimensions[$gif['url']][0] ?? null,
            'height' => $gif['height'] ?? $dimensions[$gif['url']][1] ?? null,
        ], $gifs);
    }

    /**
     * Returns the width and height of the GIFs by URL.
     *
     * @param array $urls
     *
     * @return array<string, array{0: int, 1: int}>
     */
    private static function of(array $urls): array
    {
        $dimensions = collect(Cache::many(array_map(self::cacheKey(...), $urls)))
            ->values()
            ->mapWithKeys(fn (?array $size, int $index) => [$urls[$index] => $size])
            ->filter();

        $unknownUrls = array_slice(array_values(array_diff($urls, $dimensions->keys()->all())), 0, self::MAX_READS);

        if ($unknownUrls === []) {
            return $dimensions->all();
        }

        $responses = Http::pool(fn (Pool $pool) => array_map(fn (string $url) => $pool->as($url)
            ->timeout(3)
            ->withUserAgent(config('services.nekos_best.user_agent'))
            ->withHeaders(['Range' => 'bytes=0-9'])
            ->get($url), $unknownUrls));

        foreach ($responses as $url => $response) {
            $size = $response instanceof Response && $response->successful() ? self::parse($response->body()) : null;

            if ($size !== null) {
                Cache::put(self::cacheKey($url), $size, now()->addMonth());
                $dimensions->put($url, $size);
            }
        }

        return $dimensions->all();
    }

    /**
     * Returns the width and height at the start of a GIF file.
     *
     * @param string $contents
     *
     * @return array{0: int, 1: int}|null
     */
    private static function parse(string $contents): ?array
    {
        if (strlen($contents) < 10 || !str_starts_with($contents, 'GIF8')) {
            return null;
        }

        ['width' => $width, 'height' => $height] = unpack('vwidth/vheight', $contents, 6);

        return $width > 0 && $height > 0 ? [$width, $height] : null;
    }

    /**
     * Returns the cache key of a GIF's size.
     *
     * @param string $url
     *
     * @return string
     */
    private static function cacheKey(string $url): string
    {
        return 'gif-dimensions:' . md5($url);
    }
}
