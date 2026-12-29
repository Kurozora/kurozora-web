<?php

namespace App\Console\Commands\Fixers;

use App\Enums\MediaCollection;
use App\Enums\ProfileDecorationKind;
use App\Models\ProfileDecoration;
use App\Support\Media\ImageUploadTransformer;
use File;
use Illuminate\Console\Command;
use Process;
use Str;

class ProfileDecorations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:profile_decorations
        {folder : The folder with the artwork and its manifest.json}
        {--remove : Removes the decorations in the manifest instead of importing them}
        {--dry-run : Reports what would change without writing anything}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Imports profile image and banner decorations from a folder.';

    /**
     * The decoration kinds keyed by their name in the manifest.
     *
     * @var array<string, int>
     */
    private const array KINDS = [
        'profile' => ProfileDecorationKind::ProfileImage,
        'banner' => ProfileDecorationKind::Banner,
    ];

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $folder = rtrim($this->argument('folder'), '/');
        $manifestPath = $folder . '/manifest.json';

        if (!is_file($manifestPath)) {
            $this->error('Manifest not found at ' . $manifestPath);
            return self::FAILURE;
        }

        $decorations = json_decode((string) file_get_contents($manifestPath), true);

        if (empty($decorations)) {
            $this->error('Manifest has no decorations.');
            return self::FAILURE;
        }

        return $this->option('remove') ? $this->remove($decorations) : $this->import($folder, $decorations);
    }

    /**
     * Import the given decorations.
     *
     * @param string $folder
     * @param array  $decorations
     *
     * @return int
     */
    private function import(string $folder, array $decorations): int
    {
        foreach ($decorations as $decoration) {
            $problem = $this->artworkProblem($folder . '/' . $decoration['file'], $decoration['kind'] ?? 'profile');

            if ($problem !== null) {
                $this->error($decoration['file'] . ' ' . $problem);
                return self::FAILURE;
            }
        }

        foreach ($decorations as $index => $decoration) {
            $artworkPath = $folder . '/' . $decoration['file'];
            $kind = $decoration['kind'] ?? 'profile';
            $isAnimated = ImageUploadTransformer::isAnimated($artworkPath);
            $isPremium = $decoration['premium'] ?? false;
            $details = implode(', ', array_filter([$kind, $isPremium ? 'premium' : 'default', $isAnimated ? 'animated' : null]));

            $this->line(($this->option('dry-run') ? 'Would import ' : 'Importing ') . $decoration['name'] . ' (' . $details . ')');

            if ($this->option('dry-run')) {
                continue;
            }

            $profileDecoration = ProfileDecoration::updateOrCreate(
                ['slug' => $decoration['slug']],
                ['kind' => self::KINDS[$kind], 'name' => $decoration['name'], 'is_premium' => $isPremium, 'sort_order' => $decoration['sort_order'] ?? $index]
            );
            $stillPath = $isAnimated ? $this->makeStill($artworkPath) : null;

            $profileDecoration->updateImageMedia(MediaCollection::Artwork(), $this->makeCopy($artworkPath));

            if ($stillPath === null) {
                $profileDecoration->clearMediaCollection(MediaCollection::Static);
            } else {
                $profileDecoration->updateImageMedia(MediaCollection::Static(), $stillPath);
            }
        }

        return self::SUCCESS;
    }

    /**
     * Copy an artwork to a temporary file.
     *
     * @param string $path
     *
     * @return string
     */
    private function makeCopy(string $path): string
    {
        $copyPath = $this->temporaryPath(pathinfo($path, PATHINFO_EXTENSION));
        File::copy($path, $copyPath);

        return $copyPath;
    }

    /**
     * The path of a new temporary file.
     *
     * @param string $extension
     *
     * @return string
     */
    private function temporaryPath(string $extension): string
    {
        return sys_get_temp_dir() . '/' . Str::uuid() . '.' . $extension;
    }

    /**
     * Write the first frame of an animated artwork to a temporary file.
     *
     * @param string $path
     *
     * @return string
     */
    private function makeStill(string $path): string
    {
        [$width, $height] = getimagesize($path);
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));

        if (File::mimeType($path) === 'image/webp') {
            $framePath = $this->temporaryPath('webp');
            Process::run(['webpmux', '-get', 'frame', '1', $path, '-o', $framePath])->throw();
            $frame = imagecreatefromwebp($framePath);
            [$left, $top] = $this->firstFramePosition($path);
            File::delete($framePath);
        } else {
            $frame = imagecreatefrompng($path);
            [$left, $top] = [0, 0];
        }

        $stillPath = $this->temporaryPath('png');
        imagecopy($canvas, $frame, $left, $top, 0, 0, imagesx($frame), imagesy($frame));
        imagepng($canvas, $stillPath);

        return $stillPath;
    }

    /**
     * The position of the first frame of an animated WebP on its canvas.
     *
     * @param string $path
     *
     * @return array{0: int, 1: int}
     */
    private function firstFramePosition(string $path): array
    {
        $contents = File::get($path);
        $position = substr($contents, strpos($contents, 'ANMF') + 8, 6);

        return [
            unpack('V', substr($position, 0, 3) . "\0")[1] * 2,
            unpack('V', substr($position, 3, 3) . "\0")[1] * 2,
        ];
    }

    /**
     * Remove the given decorations.
     *
     * @param array $decorations
     *
     * @return int
     */
    private function remove(array $decorations): int
    {
        $existingDecorations = ProfileDecoration::whereIn('slug', array_column($decorations, 'slug'))->get();

        foreach ($existingDecorations as $decoration) {
            $this->line(($this->option('dry-run') ? 'Would remove ' : 'Removing ') . $decoration->name);

            if (!$this->option('dry-run')) {
                $decoration->delete();
            }
        }

        return self::SUCCESS;
    }

    /**
     * The reason the artwork can't be used.
     *
     * @param string $path
     * @param string $kind
     *
     * @return string|null
     */
    private function artworkProblem(string $path, string $kind): ?string
    {
        $size = is_file($path) ? getimagesize($path) : false;
        $isBanner = $kind === 'banner';

        return match (true) {
            !array_key_exists($kind, self::KINDS) => 'needs “profile” or “banner” as its kind.',
            $size === false => 'is missing or isn’t an image.',
            !in_array($size['mime'], ['image/png', 'image/webp'], true) => 'isn’t a PNG or WebP image.',
            $isBanner && $size[0] !== $size[1] * 2 => 'isn’t twice as wide as it’s tall.',
            $isBanner && $size[0] < 1500 => 'is smaller than 1500 by 750.',
            !$isBanner && $size[0] !== $size[1] => 'isn’t square.',
            !$isBanner && $size[0] < 480 => 'is smaller than 480 by 480.',
            default => null,
        };
    }
}
