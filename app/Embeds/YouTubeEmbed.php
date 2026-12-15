<?php

namespace App\Embeds;

final class YouTubeEmbed extends Embed
{
    /**
     * Render and return the embed.
     *
     * @param array $data
     * @return string
     */
    public function getEmbed(array $data = []): string
    {
        return view('embeds.youtube', [
            'url' => $this->getUrl(),
            'poster' => $this->getPoster(),
            'title' => $this->getTitle(),
            'artist' => $this->getArtist(),
            'album' => $this->getAlbum(),
            'artworks' => $this->getArtworks(),
        ], $data)->render();
    }

    /**
     * The ID of the YouTube video a link or ID points to.
     *
     * @param string $link
     *
     * @return string|null
     */
    public static function videoID(string $link): ?string
    {
        $link = trim($link);

        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $link)) {
            return $link;
        }

        if (preg_match('#^(?:https?://)?(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^\#]*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})#', $link, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Get the embed link.
     *
     * @return string
     */
    public function getUrl(): string
    {
        return 'https://www.youtube-nocookie.com/embed/' . $this->resource->code . '?autoplay=1&iv_load_policy=3&rel=0&start=0&origin=' . config('app.url') . '&modestbranding=1&playsinline=1';
    }
}
