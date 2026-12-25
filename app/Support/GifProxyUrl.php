<?php

namespace App\Support;

class GifProxyUrl
{
    /**
     * The hosts the proxy will fetch from.
     *
     * @var string[]
     */
    const array ALLOWED_HOSTS = [
        'nekos.best',
        'cdn.gifukai.com',
    ];

    /**
     * Builds a same-origin proxy URL for a GIF hosted on a known provider.
     *
     * @param string $url
     *
     * @return string
     */
    public static function build(string $url): string
    {
        return route('gif-proxy', ['url' => $url]);
    }

    /**
     * Returns the display URL for a GIF.
     *
     * @param string $url
     *
     * @return string
     */
    public static function display(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST);

        return in_array($host, self::ALLOWED_HOSTS, true) ? self::build($url) : $url;
    }
}
