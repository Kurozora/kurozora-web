<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

final class ConnectRelease
{
    /**
     * The update feed of Kurozora Connect, relative to the public directory.
     *
     * @var string
     */
    private const string FEED_PATH = 'downloads/connect/appcast.xml';

    /**
     * The version people see.
     *
     * @var string
     */
    public readonly string $version;

    /**
     * The link to the disk image.
     *
     * @var string
     */
    public readonly string $url;

    /**
     * The size of the disk image.
     *
     * @var string
     */
    public readonly string $size;

    /**
     * The oldest version of macOS the release runs on.
     *
     * @var string
     */
    public readonly string $minimumSystemVersion;

    /**
     * The date the release came out.
     *
     * @var Carbon
     */
    public readonly Carbon $releasedAt;

    /**
     * Whether a release can be downloaded.
     *
     * @return bool
     */
    public static function isAvailable(): bool
    {
        return is_file(public_path(self::FEED_PATH));
    }

    /**
     * Returns the newest release in the update feed.
     *
     * @return self|null
     */
    public static function latest(): ?self
    {
        $path = public_path(self::FEED_PATH);
        $feed = is_file($path) ? simplexml_load_file($path) : false;
        $item = $feed === false ? null : $feed->channel->item[0];

        if ($item === null) {
            return null;
        }

        $details = $item->children('sparkle', true);
        $release = new self();
        $release->version = (string) $details->shortVersionString;
        $release->url = (string) $item->enclosure['url'];
        $release->size = Number::fileSize((int) $item->enclosure['length'], maxPrecision: 1);
        $release->minimumSystemVersion = (string) (int) $details->minimumSystemVersion;
        $release->releasedAt = Carbon::parse((string) $item->pubDate);

        return $release;
    }
}
