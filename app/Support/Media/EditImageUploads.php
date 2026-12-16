<?php

namespace App\Support\Media;

use App\Enums\ContributorTier;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

class EditImageUploads
{
    /**
     * The prefix of the identifier the API gives an uploaded image.
     *
     * @var string
     */
    const string TOKEN_PREFIX = 'upload:';

    /**
     * The minutes an uploaded image is kept before it's deleted.
     *
     * @var int
     */
    const int LIFETIME_MINUTES = 60;

    /**
     * Stores an uploaded image for the user until a change uses it.
     *
     * @param User         $user
     * @param UploadedFile $file
     *
     * @return TemporaryUploadedFile|null
     */
    public static function store(User $user, UploadedFile $file): ?TemporaryUploadedFile
    {
        $path = FileUploadConfiguration::storeTemporaryFile($file, FileUploadConfiguration::disk());

        if (!is_string($path) || $path === '') {
            throw new RuntimeException('The uploaded image couldn’t be stored.');
        }

        $upload = TemporaryUploadedFile::createFromLivewire(basename($path));

        if (!self::hold($user, $upload)) {
            self::deleteFile($upload);
            return null;
        }

        return $upload;
    }

    /**
     * Holds an uploaded image for the user when their tier has room for it.
     *
     * @param User                  $user
     * @param TemporaryUploadedFile $upload
     *
     * @return bool
     */
    public static function hold(User $user, TemporaryUploadedFile $upload): bool
    {
        return Cache::lock(self::cacheKey($user) . ':lock', 10)->block(5, function () use ($user, $upload) {
            $uploads = self::heldUploads($user);

            if (count($uploads) >= self::cap($user)) {
                return false;
            }

            $uploads[$upload->getFilename()] = now()->getTimestamp();
            Cache::put(self::cacheKey($user), $uploads, now()->addMinutes(self::LIFETIME_MINUTES));

            return true;
        });
    }

    /**
     * The user's uploaded image with the given token.
     *
     * @param User   $user
     * @param string $token
     *
     * @return TemporaryUploadedFile|null
     */
    public static function find(User $user, string $token): ?TemporaryUploadedFile
    {
        $filename = self::filename($token);

        if ($filename === null || !array_key_exists($filename, self::heldUploads($user))) {
            return null;
        }

        $upload = TemporaryUploadedFile::createFromLivewire($filename);

        return $upload->exists() ? $upload : null;
    }

    /**
     * Stops holding an uploaded image for the user and deletes it.
     *
     * @param User                  $user
     * @param TemporaryUploadedFile $upload
     *
     * @return void
     */
    public static function release(User $user, TemporaryUploadedFile $upload): void
    {
        Cache::lock(self::cacheKey($user) . ':lock', 10)->block(5, function () use ($user, $upload) {
            $uploads = self::heldUploads($user);
            unset($uploads[$upload->getFilename()]);
            Cache::put(self::cacheKey($user), $uploads, now()->addMinutes(self::LIFETIME_MINUTES));
        });

        self::deleteFile($upload);
    }

    /**
     * The number of uploaded images the user can hold at once.
     *
     * @param User $user
     *
     * @return int
     */
    public static function cap(User $user): int
    {
        $tier = $user->can('edit-catalog') ? ContributorTier::Trusted() : $user->effectiveContributorTier();

        return $tier->uploadCap();
    }

    /**
     * The token the API gives an uploaded image.
     *
     * @param TemporaryUploadedFile $upload
     *
     * @return string
     */
    public static function token(TemporaryUploadedFile $upload): string
    {
        return self::TOKEN_PREFIX . $upload->getFilename();
    }

    /**
     * Whether the value is the token of an uploaded image.
     *
     * @param mixed $value
     *
     * @return bool
     */
    public static function isToken(mixed $value): bool
    {
        return is_string($value) && str_starts_with($value, self::TOKEN_PREFIX);
    }

    /**
     * The file name in a token.
     *
     * @param string $token
     *
     * @return string|null
     */
    private static function filename(string $token): ?string
    {
        if (!self::isToken($token)) {
            return null;
        }

        $filename = substr($token, strlen(self::TOKEN_PREFIX));

        return preg_match('/^[A-Za-z0-9]+\.bin$/', $filename) === 1 ? $filename : null;
    }

    /**
     * The time each held upload was stored, by file name.
     *
     * @param User $user
     *
     * @return array<string, int>
     */
    private static function heldUploads(User $user): array
    {
        $oldestTime = now()->subMinutes(self::LIFETIME_MINUTES)->getTimestamp();

        return array_filter((array) Cache::get(self::cacheKey($user), []), fn (mixed $time) => is_int($time) && $time > $oldestTime);
    }

    /**
     * Deletes an uploaded image and its details.
     *
     * @param TemporaryUploadedFile $upload
     *
     * @return void
     */
    public static function deleteFile(TemporaryUploadedFile $upload): void
    {
        FileUploadConfiguration::storage()->delete([
            FileUploadConfiguration::path($upload->getFilename()),
            FileUploadConfiguration::path($upload->getFilename() . '.json'),
        ]);
    }

    /**
     * The cache key of the uploaded images the user holds.
     *
     * @param User $user
     *
     * @return string
     */
    private static function cacheKey(User $user): string
    {
        return 'edit-image-uploads:' . $user->id;
    }
}
