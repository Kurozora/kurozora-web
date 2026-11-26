<?php

namespace App\Console\Commands\Fixers;

use App\Models\Media;
use App\Support\Media\ImageUploadTransformer;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Laravel\Telescope\Telescope;
use Log;
use Pulse;
use Spatie\MediaLibrary\MediaCollections\Filesystem;
use Spatie\MediaLibrary\Support\File;
use Storage;
use Throwable;

class MediaFiles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:media_files
                            {--scan : Read the first bytes of every image to find files stored in another format than their row says.}
                            {--dry-run : Report the images that would be fixed without changing them.}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Converts stored images to WebP when smaller and makes their file names, mime types and content types match their contents.';

    /**
     * The mime types that aren't converted to WebP.
     *
     * @var string[]
     */
    protected const array MODERN_MIME_TYPES = [
        'image/webp',
        'image/avif',
    ];

    /**
     * The price of one S3 PUT request in US dollars.
     *
     * @var float
     */
    protected const float PUT_REQUEST_PRICE = 0.0000054;

    /**
     * The price of one S3 GET request in US dollars.
     *
     * @var float
     */
    protected const float GET_REQUEST_PRICE = 0.00000043;

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        Pulse::stopRecording();
        Telescope::stopRecording();

        $isDryRun = (bool) $this->option('dry-run');
        $isScan = (bool) $this->option('scan');
        $query = $isScan ? Media::query() : $this->mismatchedQuery();
        $total = (clone $query)->count();
        $readCount = 0;
        $fixCount = 0;
        $failureCount = 0;
        $progressBar = $this->output->createProgressBar($total);

        $query->chunkById(100, function ($mediaItems) use ($isDryRun, $isScan, &$readCount, &$fixCount, &$failureCount, $progressBar) {
            foreach ($mediaItems as $media) {
                try {
                    $contentType = null;

                    if ($isScan) {
                        $readCount++;
                        [$bytes, $contentType] = $this->readHead($media);

                        if (!$this->isMismatched($media, $bytes, $contentType)) {
                            continue;
                        }
                    }

                    if ($isDryRun) {
                        $fixCount++;
                    } elseif ($this->fix($media, $contentType)) {
                        $fixCount++;
                    }
                } catch (Throwable $throwable) {
                    $failureCount++;
                    Log::channel('stderr')->warning('Media file fix failed.', [
                        'media_id' => $media->id,
                        'error' => $throwable->getMessage(),
                    ]);
                } finally {
                    $progressBar->advance();
                }
            }
        });

        $progressBar->finish();
        $this->newLine();

        $cost = $readCount * self::GET_REQUEST_PRICE + $fixCount * (self::GET_REQUEST_PRICE + self::PUT_REQUEST_PRICE);
        $this->info(($isDryRun ? 'Would check ' : 'Fixed ') . $fixCount . ' of ' . $total . ' images with ' . $failureCount . ' failures, for about $' . number_format($cost, 2) . ' in S3 requests.');

        Pulse::startRecording();
        Telescope::startRecording();

        return Command::SUCCESS;
    }

    /**
     * Returns the media whose rows show a format that isn't served or a file name that doesn't match it.
     *
     * @return Builder
     */
    protected function mismatchedQuery(): Builder
    {
        return Media::query()
            ->where(function (Builder $query) {
                $query->whereNotIn('mime_type', self::MODERN_MIME_TYPES)
                    ->orWhere(function (Builder $query) {
                        $query->where('mime_type', '=', 'image/webp')
                            ->where('file_name', 'not like', '%.webp');
                    })
                    ->orWhere(function (Builder $query) {
                        $query->where('mime_type', '=', 'image/avif')
                            ->where('file_name', 'not like', '%.avif');
                    });
            });
    }

    /**
     * Determines whether the stored file's format or content type differs from what the row says.
     *
     * @param Media $media
     * @param string $bytes
     * @param ?string $contentType
     * @return bool
     */
    protected function isMismatched(Media $media, string $bytes, ?string $contentType): bool
    {
        $mimeType = $this->mimeTypeOf($bytes);

        if ($mimeType === null || !in_array($mimeType, self::MODERN_MIME_TYPES, true)) {
            return true;
        }

        $expectedFileName = ImageUploadTransformer::fileNameForMimeType($media->file_name, $mimeType);

        return $mimeType !== $media->mime_type || $mimeType !== $contentType || $expectedFileName !== $media->file_name;
    }

    /**
     * Returns the first bytes and the content type of the stored file.
     *
     * @param Media $media
     * @return array{0: string, 1: ?string}
     */
    protected function readHead(Media $media): array
    {
        $disk = Storage::disk($media->disk);
        $path = $media->getPathRelativeToRoot();

        if ($disk instanceof AwsS3V3Adapter) {
            $object = $disk->getClient()->getObject([
                'Bucket' => $disk->getConfig()['bucket'],
                'Key' => $disk->path($path),
                'Range' => 'bytes=0-15',
            ]);

            return [(string) $object['Body'], $object['ContentType'] ?? null];
        }

        $stream = $disk->readStream($path);
        $bytes = (string) fread($stream, 16);
        fclose($stream);

        return [$bytes, $disk->mimeType($path) ?: null];
    }

    /**
     * Returns the mime type the given leading bytes of an image mark.
     *
     * @param string $bytes
     * @return ?string
     */
    protected function mimeTypeOf(string $bytes): ?string
    {
        return match (true) {
            str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP' => 'image/webp',
            str_starts_with($bytes, "\xFF\xD8\xFF") => 'image/jpeg',
            str_starts_with($bytes, "\x89PNG") => 'image/png',
            str_starts_with($bytes, 'GIF8') => 'image/gif',
            in_array(substr($bytes, 4, 8), ['ftypavif', 'ftypavis'], true) => 'image/avif',
            default => null,
        };
    }

    /**
     * Stores the file as WebP when smaller, under a name and mime type matching its contents.
     *
     * @param Media $media
     * @param ?string $contentType
     * @return bool
     */
    protected function fix(Media $media, ?string $contentType): bool
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'media-file');

        try {
            file_put_contents($temporaryPath, Storage::disk($media->disk)->get($media->getPathRelativeToRoot()));

            $isConverted = (new ImageUploadTransformer)->transform($temporaryPath, $media->collection_name);
            $mimeType = File::getMimeType($temporaryPath);
            $fileName = ImageUploadTransformer::fileNameForMimeType($media->file_name, $mimeType);
            $hasWrongContentType = $contentType !== null && $contentType !== $mimeType;

            if (!$isConverted && !$hasWrongContentType && $fileName === $media->file_name && $mimeType === $media->mime_type) {
                return false;
            }

            $dimensions = getimagesize($temporaryPath);

            app(Filesystem::class)->copyToMediaLibrary($temporaryPath, $media, null, $fileName);

            $media->file_name = $fileName;
            $media->mime_type = $mimeType;
            $media->size = filesize($temporaryPath);

            if ($dimensions !== false) {
                $media->setCustomProperty('width', $dimensions[0]);
                $media->setCustomProperty('height', $dimensions[1]);
            }

            $media->saveQuietly();

            return true;
        } finally {
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
        }
    }
}
