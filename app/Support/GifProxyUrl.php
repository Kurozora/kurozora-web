<?php

namespace App\Support;

class GifProxyUrl
{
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
}
