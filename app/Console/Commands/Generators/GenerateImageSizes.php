<?php

namespace App\Console\Commands\Generators;

use App\Enums\MediaCollection;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Media;
use App\Models\Platform;
use App\Models\Season;
use App\Models\Studio;
use App\Models\Volume;
use App\Support\Media\ImageAttributeGenerator;
use App\Support\Media\ImageSizeGenerator;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Laravel\Telescope\Telescope;
use Log;
use Pulse;
use Storage;
use Throwable;

class GenerateImageSizes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'generate:image-sizes
                            {--type=* : Limit to anime, manga, game, live-action, season, episode, volume, platform or studio}
                            {--collection=* : Limit to poster or banner}
                            {--dry-run : Count the copies and their cost without creating them}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create the sized copies of stored posters and banners, and fill in their missing colors.';

    /**
     * The model classes whose posters and banners get sized copies.
     *
     * @var array<string, class-string>
     */
    private const array MODEL_CLASSES = [
        'anime' => Anime::class,
        'manga' => Manga::class,
        'game' => Game::class,
        'live-action' => LiveAction::class,
        'season' => Season::class,
        'episode' => Episode::class,
        'volume' => Volume::class,
        'platform' => Platform::class,
        'studio' => Studio::class,
    ];

    /**
     * The price of one S3 PUT request in US dollars.
     *
     * @var float
     */
    private const float PUT_REQUEST_PRICE = 0.0000054;

    /**
     * The price of one S3 GET request in US dollars.
     *
     * @var float
     */
    private const float GET_REQUEST_PRICE = 0.00000043;

    /**
     * The generator that creates the sized copies.
     *
     * @var ImageSizeGenerator
     */
    private ImageSizeGenerator $sizeGenerator;

    /**
     * The generator that creates the colors.
     *
     * @var ImageAttributeGenerator
     */
    private ImageAttributeGenerator $attributeGenerator;

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        if (!$isDryRun && !extension_loaded('imagick')) {
            $this->error('Imagick is needed to read the color space of each image. Run this in the production image.');

            return Command::FAILURE;
        }

        Pulse::stopRecording();
        Telescope::stopRecording();

        $this->sizeGenerator = new ImageSizeGenerator;
        $this->attributeGenerator = new ImageAttributeGenerator;
        $types = $this->option('type') ?: array_keys(self::MODEL_CLASSES);
        $collections = $this->option('collection') ?: [MediaCollection::Poster, MediaCollection::Banner];
        $morphClasses = array_map(fn (string $modelClass) => (new $modelClass)->getMorphClass(), array_intersect_key(self::MODEL_CLASSES, array_flip($types)));

        $query = Media::query()
            ->whereIn('model_type', array_values($morphClasses))
            ->whereIn('collection_name', $collections)
            ->where(function ($query) {
                $query->where('generated_conversions', 'not like', '%bb"%')
                    ->orWhere('custom_properties', 'not like', '%"color_space"%');
            });

        [$downloadCount, $copyCount, $colorCount] = $isDryRun ? $this->countWork($query) : $this->doWork($query);

        $cost = $copyCount * self::PUT_REQUEST_PRICE + $downloadCount * self::GET_REQUEST_PRICE;
        $this->info(($isDryRun ? 'Would download ' : 'Downloaded ') . $downloadCount . ' images, ' . ($isDryRun ? 'create ' : 'created ') . $copyCount . ' copies and ' . ($isDryRun ? 'fill ' : 'filled ') . 'colors for ' . $colorCount . ' images, for about $' . number_format($cost, 2) . ' in S3 requests.');

        Pulse::startRecording();
        Telescope::startRecording();

        return Command::SUCCESS;
    }

    /**
     * Counts the downloads, copies and color fills of the given media in one grouped query.
     *
     * @param Builder $query
     * @return int[]
     */
    protected function countWork(Builder $query): array
    {
        $groups = $query->toBase()
            ->select(['collection_name', 'custom_properties->width as width', 'custom_properties->height as height'])
            ->selectRaw('generated_conversions like ? as has_copies', ['%bb"%'])
            ->selectRaw('custom_properties like ? as has_colors', ['%"color_space"%'])
            ->selectRaw('count(*) as media_count')
            ->groupBy('collection_name', 'width', 'height', 'has_copies', 'has_colors')
            ->get();
        $downloadCount = 0;
        $copyCount = 0;
        $colorCount = 0;

        foreach ($groups as $group) {
            $mediaCount = (int) $group->media_count;
            $expectedBoxes = $this->expectedBoxes((int) $group->width, (int) $group->height, $group->collection_name);
            $needsCopies = !$group->has_copies && $expectedBoxes !== [];
            $needsColors = !$group->has_colors;

            if ($needsCopies || $needsColors) {
                $downloadCount += $mediaCount;
                $colorCount += $needsColors ? $mediaCount : 0;
                $copyCount += $needsCopies ? $mediaCount * count($expectedBoxes ?? ImageSizeGenerator::boxesFor($group->collection_name)) : 0;
            }
        }

        return [$downloadCount, $copyCount, $colorCount];
    }

    /**
     * Creates the copies and colors of the given media and counts the work done.
     *
     * @param Builder $query
     * @return int[]
     */
    protected function doWork(Builder $query): array
    {
        $downloadCount = 0;
        $copyCount = 0;
        $colorCount = 0;
        $bar = $this->output->createProgressBar($query->count());

        $query->chunkById(100, function (Collection $medias) use ($bar, &$downloadCount, &$copyCount, &$colorCount) {
            $medias->each(function (Media $media) use ($bar, &$downloadCount, &$copyCount, &$colorCount) {
                $expectedBoxes = $this->expectedBoxes((int) $media->getCustomProperty('width'), (int) $media->getCustomProperty('height'), $media->collection_name);
                $needsCopies = !$this->hasCopies($media) && $expectedBoxes !== [];
                $needsColors = !$media->hasCustomProperty('color_space');

                if ($needsCopies || $needsColors) {
                    $downloadCount++;
                    $colorCount += (int) $needsColors;

                    try {
                        $copyCount += $this->process($media, $needsCopies, $needsColors);
                    } catch (Throwable $throwable) {
                        Log::channel('stderr')->warning('Image size backfill failed.', [
                            'media_id' => $media->id,
                            'error' => $throwable->getMessage(),
                        ]);
                    }
                }

                $bar->advance();
            });
        });

        $bar->finish();
        $this->newLine();

        return [$downloadCount, $copyCount, $colorCount];
    }

    /**
     * Returns the boxes of the given collection that an image of the given size doesn't fit inside.
     *
     * @param int $width
     * @param int $height
     * @param string $collectionName
     * @return null|array<int, array{0: int, 1: int}>
     */
    protected function expectedBoxes(int $width, int $height, string $collectionName): ?array
    {
        if ($width <= 0 || $height <= 0) {
            return null;
        }

        return ImageSizeGenerator::boxesSmallerThan($width, $height, $collectionName);
    }

    /**
     * Determines whether the given media already has sized copies.
     *
     * @param Media $media
     * @return bool
     */
    protected function hasCopies(Media $media): bool
    {
        foreach (ImageSizeGenerator::boxesFor($media->collection_name) as $box) {
            if ($media->hasGeneratedConversion(ImageSizeGenerator::conversionName($box))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Downloads the given media's image once to create its sized copies and colors.
     *
     * @param Media $media
     * @param bool $needsCopies
     * @param bool $needsColors
     * @return int
     */
    protected function process(Media $media, bool $needsCopies, bool $needsColors): int
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'media-sizes');
        $media->timestamps = false;

        try {
            file_put_contents($temporaryPath, Storage::disk($media->disk)->get($media->getPathRelativeToRoot()));

            if ($needsColors) {
                $media->custom_properties = array_merge(
                    $media->custom_properties,
                    $this->attributeGenerator->colorsFor($temporaryPath),
                    $this->attributeGenerator->dimensionsFor($temporaryPath)
                );
            }

            $copyPaths = $needsCopies ? $this->sizeGenerator->createCopies($temporaryPath, $media->collection_name) : [];

            if ($copyPaths === []) {
                $media->save();
            } else {
                $this->sizeGenerator->storeCopies($media, $copyPaths);
            }

            return count($copyPaths);
        } finally {
            @unlink($temporaryPath);
        }
    }
}
