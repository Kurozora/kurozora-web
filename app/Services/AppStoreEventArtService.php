<?php

namespace App\Services;

use App\Enums\MediaCollection;
use App\Models\Anime;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Browsershot\Browsershot;

class AppStoreEventArtService
{
    /**
     * The disk the rendered assets are written to.
     *
     * @var string
     */
    protected string $disk = 'local';

    /**
     * The directory the rendered assets are written to.
     *
     * @var string
     */
    protected string $directory = 'app-store-events';

    /**
     * Render the 1920x1080 event card for one locale.
     *
     * @param Anime $anime
     * @param string $locale
     * @param string $title
     * @param string $badge
     *
     * @return string
     */
    public function renderCard(Anime $anime, string $locale, string $title, string $badge): string
    {
        return $this->render('app-store.events.card', [
            'artwork' => $this->artwork($anime, MediaCollection::Banner, MediaCollection::Poster),
            'title' => $title,
            'badgeLine' => $this->badgeLine($anime, $badge),
            'titleFontSize' => $this->titleFontSize($title, 112),
        ], 1920, 1080, $this->path($anime, $locale, 'card.png'));
    }

    /**
     * Render the 1080x1920 event details page for one locale.
     *
     * @param Anime $anime
     * @param string $locale
     * @param string $title
     * @param string $badge
     *
     * @return string
     */
    public function renderDetails(Anime $anime, string $locale, string $title, string $badge): string
    {
        return $this->render('app-store.events.details', [
            'artwork' => $this->artwork($anime, MediaCollection::Poster, MediaCollection::Banner),
            'title' => $title,
            'badgeLine' => $this->badgeLine($anime, $badge),
            'titleFontSize' => $this->titleFontSize($title, 84),
        ], 1080, 1920, $this->path($anime, $locale, 'details.png'));
    }

    /**
     * Screenshot a view at an exact pixel size.
     *
     * @param string $view
     * @param array $data
     * @param int $width
     * @param int $height
     * @param string $relativePath
     *
     * @return string
     */
    protected function render(string $view, array $data, int $width, int $height, string $relativePath): string
    {
        $disk = Storage::disk($this->disk);
        $disk->makeDirectory(dirname($relativePath));

        $absolutePath = $disk->path($relativePath);

        Browsershot::html(view($view, $data)->render())
            ->windowSize($width, $height)
            ->deviceScaleFactor(1)
            ->setScreenshotType('png')
            ->timeout(120)
            ->save($absolutePath);

        if (!is_file($absolutePath)) {
            throw new RuntimeException(sprintf('Event art was not written to %s.', $absolutePath));
        }

        return $absolutePath;
    }

    /**
     * Encode the anime's key art as a data uri.
     *
     * @param Anime $anime
     * @param string $preferred
     * @param string $fallback
     *
     * @return string|null
     */
    protected function artwork(Anime $anime, string $preferred, string $fallback): ?string
    {
        foreach ([$preferred, $fallback] as $collection) {
            $media = $anime->getFirstMedia($collection);

            if ($media === null) {
                continue;
            }

            $contents = @file_get_contents($media->getPath());

            if ($contents === false) {
                continue;
            }

            return 'data:' . $media->mime_type . ';base64,' . base64_encode($contents);
        }

        return null;
    }

    /**
     * Build the badge line shown above the title.
     *
     * @param Anime $anime
     * @param string $badge
     *
     * @return string
     */
    protected function badgeLine(Anime $anime, string $badge): string
    {
        $parts = [Str::title(str_replace('_', ' ', strtolower($badge)))];

        $season = trim(($anime->air_season?->description ?? '') . ' ' . ($anime->started_at?->format('Y') ?? ''));

        if ($season !== '') {
            $parts[] = $season;
        }

        return implode(' · ', $parts);
    }

    /**
     * Pick a title size that keeps a long title inside the safe margin.
     *
     * @param string $title
     * @param int $base
     *
     * @return int
     */
    protected function titleFontSize(string $title, int $base): int
    {
        $length = mb_strlen($title);

        $scale = match (true) {
            $length <= 24 => 1.0,
            $length <= 40 => 0.80,
            $length <= 60 => 0.65,
            default => 0.52,
        };

        return (int) round($base * $scale);
    }

    /**
     * Build the disk-relative path of one rendered asset.
     *
     * @param Anime $anime
     * @param string $locale
     * @param string $fileName
     *
     * @return string
     */
    protected function path(Anime $anime, string $locale, string $fileName): string
    {
        return $this->directory . '/' . $anime->id . '/' . $locale . '/' . $fileName;
    }
}
