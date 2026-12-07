<?php

namespace App\Services;

use App\Enums\LibraryCellStyle;
use App\Enums\MediaCollection;
use App\Enums\ThemeSlot;
use App\Enums\UserLibraryKind;
use App\Models\LibraryEmbed;
use finfo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Throwable;

class LibraryEmbedCardService
{
    /**
     * The number of seconds a rendered card stays cached.
     *
     * @var int
     */
    const int CACHE_TTL = 1800;

    /**
     * The version of the card's markup.
     *
     * @var int
     */
    const int VERSION = 6;

    /**
     * Renders the image card of a library embed as SVG.
     *
     * @param LibraryEmbed $libraryEmbed
     *
     * @return string
     */
    public function render(LibraryEmbed $libraryEmbed): string
    {
        $libraryEmbed->loadMissing(['user']);

        $cacheKey = implode(':', [
            'library-embed-card',
            self::VERSION,
            $libraryEmbed->public_id,
            $libraryEmbed->previewVersion(),
            $libraryEmbed->user->state_version,
            app()->getLocale(),
        ]);

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($libraryEmbed) {
            $titles = $libraryEmbed->titles();

            return view('embed.library-card', [
                'libraryEmbed' => $libraryEmbed,
                'titles' => $titles,
                'posters' => $this->images($titles, [MediaCollection::Poster], 'anime_poster.webp'),
                'banners' => $libraryEmbed->cell_style === LibraryCellStyle::Detailed
                    ? $this->images($titles, [MediaCollection::Banner, MediaCollection::Poster], 'anime_banner.webp')
                    : [],
                'emptyImage' => $titles->isEmpty() ? $this->emptyImage($libraryEmbed) : null,
                'userRatings' => $libraryEmbed->userRatings($titles),
                'watchedEpisodeCounts' => $libraryEmbed->watchedEpisodeCounts($titles),
                'lightColors' => $libraryEmbed->themeColors(ThemeSlot::LIGHT),
                'darkColors' => $libraryEmbed->themeColors(ThemeSlot::DARK),
                'wrap' => fn (string $text, float $width, float $fontSize, ?int $maximumLines = null) => $this->lines($text, $width, $fontSize, $maximumLines),
            ])->render();
        });
    }

    /**
     * Splits text into the lines that fit the given width.
     *
     * @param string   $text
     * @param float    $width
     * @param float    $fontSize
     * @param int|null $maximumLines
     *
     * @return string[]
     */
    public function lines(string $text, float $width, float $fontSize, ?int $maximumLines = null): array
    {
        $lines = [];
        $line = '';

        foreach (preg_split('/(?<=\s)/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            if ($this->textWidth(rtrim($line . $word), $fontSize) <= $width) {
                $line .= $word;
                continue;
            }

            if ($line !== '') {
                $lines[] = rtrim($line);
                $line = '';
            }

            foreach (mb_str_split($word) as $character) {
                if ($line !== '' && $this->textWidth(rtrim($line . $character), $fontSize) > $width) {
                    $lines[] = rtrim($line);
                    $line = '';
                }

                $line .= $character;
            }
        }

        if (trim($line) !== '') {
            $lines[] = rtrim($line);
        }

        if ($maximumLines !== null && count($lines) > $maximumLines) {
            $lines = array_slice($lines, 0, $maximumLines);
            $lastLine = $lines[$maximumLines - 1];

            while ($lastLine !== '' && $this->textWidth($lastLine . '…', $fontSize) > $width) {
                $lastLine = mb_substr($lastLine, 0, -1);
            }

            $lines[$maximumLines - 1] = rtrim($lastLine) . '…';
        }

        return $lines;
    }

    /**
     * The estimated width of text in the system font.
     *
     * @param string $text
     * @param float  $fontSize
     *
     * @return float
     */
    protected function textWidth(string $text, float $fontSize): float
    {
        $width = 0.0;

        foreach (mb_str_split($text) as $character) {
            $width += match (true) {
                mb_strwidth($character) === 2 => 1.0,
                (bool) preg_match('/[\s.,:;\'!|ijlrtf]/u', $character) => 0.32,
                (bool) preg_match('/[\p{Lu}mw@%]/u', $character) => 0.7,
                default => 0.56,
            };
        }

        return $width * $fontSize;
    }

    /**
     * The first available image of each title from the given collections as data URIs.
     *
     * @param Collection $titles
     * @param array      $collections
     * @param string     $placeholder
     *
     * @return array
     */
    protected function images(Collection $titles, array $collections, string $placeholder): array
    {
        return $titles
            ->mapWithKeys(fn (Model $title) => [$title->id => $this->image($title, $collections, $placeholder)])
            ->all();
    }

    /**
     * The first available image of a title from the given collections as a data URI.
     *
     * @param Model  $title
     * @param array  $collections
     * @param string $placeholder
     *
     * @return string
     */
    protected function image(Model $title, array $collections, string $placeholder): string
    {
        $media = collect($collections)
            ->map(fn (string $collection) => $title->getFirstMedia($collection))
            ->filter()
            ->first();
        $contents = null;

        if ($media !== null) {
            try {
                $contents = Storage::disk($media->smallestCopyDisk())->get($media->smallestCopyPath());
            } catch (Throwable $throwable) {
                report($throwable);
            }
        }

        return $this->dataURI($contents ?? File::get(public_path('images/static/placeholders/' . $placeholder)));
    }

    /**
     * The library's empty state image as a data URI.
     *
     * @param LibraryEmbed $libraryEmbed
     *
     * @return string
     */
    protected function emptyImage(LibraryEmbed $libraryEmbed): string
    {
        $fileName = UserLibraryKind::fromValue($libraryEmbed->kind)->emptyLibraryImage();

        return $this->dataURI(File::get(public_path('images/static/placeholders/' . $fileName)));
    }

    /**
     * The given image contents as a data URI.
     *
     * @param string $contents
     *
     * @return string
     */
    protected function dataURI(string $contents): string
    {
        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->buffer($contents) ?: 'image/webp';

        return 'data:' . $mimeType . ';base64,' . base64_encode($contents);
    }
}
