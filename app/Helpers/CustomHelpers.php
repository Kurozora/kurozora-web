<?php

use App\Enums\SeasonOfYear;
use App\Exceptions\AppStore\AppleRootCertificateUnavailableException;
use App\Services\AppStoreConnectService;
use App\Services\AppStoreService;
use AppStoreServerLibrary\AppStoreServerAPIClient;
use AppStoreServerLibrary\Models\Environment;
use AppStoreServerLibrary\SignedDataVerifier;
use AppStoreServerLibrary\SignedDataVerifier\VerificationException;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Vite;

// Create a deeplink iOS URL
if (!function_exists('ios_app_url')) {
    function ios_app_url($path): string
    {
        return config('app.ios_app_protocol') . $path;
    }
}

if (!function_exists('title_text')) {
    /**
     * Get the page title with every closing title tag in it broken by a word joiner.
     *
     * @param mixed $title
     *
     * @return string
     */
    function title_text(mixed $title): string
    {
        return preg_replace('/<(?=\/title)/i', "<\u{2060}", trim((string) $title));
    }
}

if (!function_exists('icu_locale')) {
    /**
     * Get the ICU locale matching the application's current locale.
     *
     * @return string
     */
    function icu_locale(): string
    {
        return app()->getLocale();
    }
}

if (!function_exists('localized_date')) {
    /**
     * Get the parts of a date in the order of the application's current locale.
     *
     * @param DateTimeInterface $date
     * @param string            $skeleton
     *
     * @return string
     */
    function localized_date(DateTimeInterface $date, string $skeleton): string
    {
        $pattern = (new IntlDatePatternGenerator(icu_locale()))->getBestPattern($skeleton);

        return (new IntlDateFormatter(icu_locale(), timezone: $date->getTimezone(), pattern: $pattern))->format($date);
    }
}

if (!function_exists('localized_list')) {
    /**
     * Join the given items the way the application's current locale writes a list.
     *
     * @param iterable|null $items
     *
     * @return string
     */
    function localized_list(?iterable $items): string
    {
        $items = collect($items)
            ->filter(fn (mixed $item) => filled($item))
            ->values()
            ->all();

        return $items === [] ? '' : (string) (new IntlListFormatter(icu_locale()))->format($items);
    }
}

if (!function_exists('origin_language')) {
    /**
     * Get the ISO 639-1 language most likely spoken in a country.
     *
     * @param string|null $country
     * @return string|null
     */
    function origin_language(?string $country): ?string
    {
        if (empty($country)) {
            return null;
        }

        $tag = Locale::addLikelySubtags('und_' . strtoupper($country));

        if (empty($tag)) {
            return null;
        }

        // Languages are stored as ISO 639-1.
        $language = Locale::getPrimaryLanguage($tag);

        return strlen((string) $language) === 2 ? $language : null;
    }
}

if (!function_exists('ordinal_number')) {
    function ordinal_number(int|float $number): bool|string
    {
        return (new NumberFormatter(icu_locale(), NumberFormatter::ORDINAL))->format($number);
    }
}

if (!function_exists('round_to_nearest_quarter')) {
    /**
     * Rounds the given integer to the nearest quarter.
     *
     * @param int|float $number
     *
     * @return int
     */
    function round_to_nearest_quarter(int|float $number): int
    {
        if ($number == 0) {
            return 0; // Special case: 0 is already a multiple of any power of 10
        }

        $magnitude = pow(10, floor(log10(abs($number)))); // Calculate the magnitude of the number

        if ($number > 100) {
            $quarter = $magnitude / 4; // Determine the quarter for the current magnitude
        } else {
            $quarter = $magnitude;
        }

        $roundedValue = floor($number / $quarter) * $quarter;

        return (int) $roundedValue;
    }
}

if (!function_exists('number_shorten')) {
    /**
     * Shorten the number and append a unit.
     *
     * Units: Thousand (K), Million (M), Billion (B), Trillion (T), Quadrillion (Qa), Quintillion (Qi), Sextillion (Sx), Septillion (Sp), Octillion (Oc), Nonillion (No), Decillion (Dc), Undecillion (Ud), Duodecillion (Dd), Tredecillion (Td), Quattuordecillion (Qat), Quinquadecillion (Qid), Sexdecillion (Sxd), Septendecillion (Spd), Octodecillion (Ocd), Novendecillion (Nod), Vigintillion(Vg), Vunvigintillion (Uvg)
     *
     * @param int|float $number
     * @param int $precision
     * @param bool $abbreviated
     * @return string
     */
    function number_shorten(int|float $number, int $precision = 3, bool $abbreviated = false): string
    {
        if ($number == 0) {
            return '0';
        }


        if ($abbreviated) {
            $suffixes = ['', 'K', 'M', 'B', 'T', 'Qa', 'Qi', 'Sx', 'Sp', 'Oc', 'No', 'Dc', 'Ud', 'Dd', 'Td', 'Qat', 'Qid', 'Sxd', 'Spd', 'Ocd', 'Nod', 'Vg', 'Uvg'];
        } else {
            $suffixes = ['', 'Thousand', 'Million', 'Billion', 'Trillion', 'Quadrillion', 'Quintillion', 'Sextillion', 'Septillion', 'Octillion', 'Nonillion ', 'Decillion', 'Undecillion', 'Duodecillion', 'Tredecillion', 'Quattuordecillion', 'Quinquadecillion', 'Sexdecillion', 'Septendecillion', 'Octodecillion', 'Novendecillion', 'Vigintillion', 'Vunvigintillion'];
        }
        $index = (int) log(abs($number), 1000);
        $index = max(0, min(count($suffixes) - 1, $index)); // Clamps to a valid suffixes' index
        $formattedNumber = number_format($number / 1000 ** $index, $precision);
        if ($abbreviated) {
            $unit = $suffixes[$index];
        } else {
            $unit = $suffixes[$index] ? ' ' . $suffixes[$index] : $suffixes[$index];
        }
        return $formattedNumber . $unit;
    }
}

if (!function_exists('number_to_words')) {
    /**
     * Convert the given number to words.
     *
     * @param float|int $number
     *
     * @return string
     */
    function number_to_words(float|int $number): string
    {
        $formatter = new NumberFormatter(icu_locale(), NumberFormatter::SPELLOUT);
        return $formatter->format($number);
    }
}

if (!function_exists('size_shorten')) {
    /**
     * Shorten the size and append a unit.
     *
     * Units: Bytes (B), Kilobytes (KB), Megabytes (MB), Gigabytes (GB), Terabytes (TB), Petabytes (PB)
     *
     * @param int|float $size
     * @param int $precision
     * @param bool $abbreviated
     * @return string
     */
    function size_shorten(int|float $size, int $precision = 2, bool $abbreviated = false): string
    {
        if ($abbreviated) {
            $suffixes = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        } else {
            $suffixes = ['Bytes', 'Kilobytes', 'Megabytes', 'Gigabytes', 'Terabytes', 'Petabytes'];
        }
        $index = log($size) / log(1024);
        $formattedSize = round(pow(1024, $index - floor($index)), $precision);
        if ($abbreviated) {
            $unit = $suffixes[$index];
        } else {
            $unit = $suffixes[$index] ? ' ' . $suffixes[$index] : $suffixes[$index];
        }
        return $formattedSize . $unit;
    }
}

if (!function_exists('create_studio_banner_from')) {
    /**
     * Creates a banner image for a studio and returns the path.
     *
     * @param Collection $images
     * @param string $absoluteFilePath
     * @return string
     */
    function create_studio_banner_from(Collection $images, string $absoluteFilePath): string
    {
        // Create a new banner image canvas
        $bannerImageCanvas = imagecreatetruecolor(1920, 1080);
        $imageCount = $images->count();

        // Get dimensions, load images and copy to the canvas
        foreach ($images as $key => $image) {
            // Get dimensions of the image
            [${'width_' . $key}, ${'height_' . $key}] = getimagesize($image);

            // Load the image
            ${'image_' . $key} = imagecreatefromwebp($image);

            if ($imageCount == 10) {
                // Copy the image to the banner canvas
                if ($key >= 5) { // Copy image to bottom row when reaching 5th image
                    imagecopyresized($bannerImageCanvas, ${'image_' . $key}, ($key - 5) * 384, 540, 0, 0, 384, 540, ${'width_' . $key}, ${'height_' . $key});
                } else { // Copy image to top row
                    imagecopyresized($bannerImageCanvas, ${'image_' . $key}, $key * 384, 0, 0, 0, 384, 540, ${'width_' . $key}, ${'height_' . $key});
                }
            } else if ($imageCount == 7) {
                // Copy the image to the banner canvas
                if ($key == 0) {
                    imagecopyresized($bannerImageCanvas, ${'image_' . $key}, 0, 0, 0, 0, 770, 1080, ${'width_' . $key}, ${'height_' . $key});
                } else if ($key >= 4) { // Copy image to bottom row
                    imagecopyresized($bannerImageCanvas, ${'image_' . $key}, 770 + (($key - 4) * 384), 540, 0, 0, 384, 540, ${'width_' . $key}, ${'height_' . $key});
                } else { // Copy image to top row
                    imagecopyresized($bannerImageCanvas, ${'image_' . $key}, 770 + (($key - 1) * 384), 0, 0, 0, 384, 540, ${'width_' . $key}, ${'height_' . $key});
                }
            } else if ($imageCount == 4) {
                // Copy the image to the banner canvas
                if ($key <= 1) {
                    imagecopyresized($bannerImageCanvas, ${'image_' . $key}, $key * 770, 0, 0, 0, 770, 1080, ${'width_' . $key}, ${'height_' . $key});
                } else if ($key % 2 != 0) { // Copy image to bottom row
                    imagecopyresized($bannerImageCanvas, ${'image_' . $key}, 770 * 2, 540, 0, 0, 384, 540, ${'width_' . $key}, ${'height_' . $key});
                } else { // Copy image to top row
                    imagecopyresized($bannerImageCanvas, ${'image_' . $key}, 770 * 2, 0, 0, 0, 384, 540, ${'width_' . $key}, ${'height_' . $key});
                }
            }
        }

        // Save the resulting image to disk as WebP
        imagewebp($bannerImageCanvas, $absoluteFilePath);

        // Remove images from memory
        imagedestroy($bannerImageCanvas);
        foreach ($images as $key => $image) {
            imagedestroy(${'image_' . $key});
        }

        return $absoluteFilePath;
    }
}

if (!function_exists('season_of_year')) {
    /**
     * Get season of year value.
     *
     * Seasons aren’t year specific, but month specific.
     * As such, any date passed will have its year set
     * to `0`.
     *
     * @param Carbon|null $date
     * @return SeasonOfYear
     */
    function season_of_year(?Carbon $date = null): SeasonOfYear
    {
        $date = ($date ?? now())
            ->copy()
            ->setYear(0);

        $winter = SeasonOfYear::Winter()->startDate();
        $spring = SeasonOfYear::Spring()->startDate();
        $summer = SeasonOfYear::Summer()->startDate();
        $fall = SeasonOfYear::Fall()->startDate();

        return match (true) {
            $date >= $spring && $date < $summer => SeasonOfYear::Spring(),
            $date >= $summer && $date < $fall => SeasonOfYear::Summer(),
            $date >= $fall && $date > $winter => SeasonOfYear::Fall(),
            default => SeasonOfYear::Winter(),
        };
    }
}

if (!function_exists('yesterday')) {
    /**
     * Create a new Carbon instance for yesterday's time.
     *
     * @param DateTimeZone|string|null  $tz
     * @return \Illuminate\Support\Carbon
     */
    function yesterday(DateTimeZone|string|null $tz = null): \Illuminate\Support\Carbon
    {
        return Date::yesterday($tz);
    }
}

if (!function_exists('hsv_to_hex')) {
    /**
     * Convert the given hue, saturation and value to a hexadecimal color code.
     *
     * @param float $hue
     * @param float $saturation
     * @param float $value
     *
     * @return string
     */
    function hsv_to_hex(float $hue, float $saturation, float $value): string
    {
        $hue = fmod(fmod($hue, 360) + 360, 360);

        $chroma = $value * $saturation;
        $secondary = $chroma * (1 - abs(fmod($hue / 60, 2) - 1));
        $offset = $value - $chroma;

        [$red, $green, $blue] = match ((int) ($hue / 60)) {
            0 => [$chroma, $secondary, 0],
            1 => [$secondary, $chroma, 0],
            2 => [0, $chroma, $secondary],
            3 => [0, $secondary, $chroma],
            4 => [$secondary, 0, $chroma],
            default => [$chroma, 0, $secondary],
        };

        return sprintf(
            '#%02x%02x%02x',
            (int) round(($red + $offset) * 255),
            (int) round(($green + $offset) * 255),
            (int) round(($blue + $offset) * 255)
        );
    }
}

if (!function_exists('hex_to_hsv')) {
    /**
     * Convert the given hexadecimal color code to hue, saturation and value.
     *
     * @param string $color
     *
     * @return array
     */
    function hex_to_hsv(string $color): array
    {
        $hex = ltrim($color, '#');

        if (strlen($hex) !== 6) {
            return [0.0, 0.0, 0.0];
        }

        $red = hexdec(substr($hex, 0, 2)) / 255;
        $green = hexdec(substr($hex, 2, 2)) / 255;
        $blue = hexdec(substr($hex, 4, 2)) / 255;

        $highest = max($red, $green, $blue);
        $lowest = min($red, $green, $blue);
        $chroma = $highest - $lowest;

        $hue = match (true) {
            $chroma == 0.0 => 0.0,
            $highest === $red => 60 * fmod(($green - $blue) / $chroma, 6),
            $highest === $green => 60 * ((($blue - $red) / $chroma) + 2),
            default => 60 * ((($red - $green) / $chroma) + 4),
        };

        return [fmod($hue + 360, 360), $highest > 0 ? $chroma / $highest : 0.0, $highest];
    }
}

if (!function_exists('generate_spectrum_color')) {
    /**
     * Generate the color sitting at the given step of the shared spectrum.
     *
     * Neighbouring steps sit a fixed distance apart on the hue wheel, so a resource
     * can hand out the step before or after its own to meet its neighbour on a
     * color they both carry.
     *
     * @param int $step
     *
     * @return string
     */
    function generate_spectrum_color(int $step): string
    {
        $anchorStep = 2026;
        $anchorHue = 150;
        $hueStride = 38;

        return hsv_to_hex($anchorHue + ($anchorStep - $step) * $hueStride, 0.68, 0.82);
    }
}

if (!function_exists('lit_variant_color')) {
    /**
     * Turn the given color into the light it would cast, rotated around the hue wheel.
     *
     * @param string $color
     * @param float $hueShift
     *
     * @return string
     */
    function lit_variant_color(string $color, float $hueShift): string
    {
        [$hue, $saturation, $value] = hex_to_hsv($color);

        return hsv_to_hex($hue + $hueShift, min($saturation * 0.65, 0.55), 1.0);
    }
}

if (!function_exists('color_is_light')) {
    /**
     * Determine whether the given color is bright enough to need dark content on top of it.
     *
     * Uses sRGB linearization and BT.709 coefficients, matching the apps.
     *
     * @param string $color
     *
     * @return bool
     */
    function color_is_light(string $color): bool
    {
        $hex = ltrim($color, '#');

        if (strlen($hex) !== 6) {
            return false;
        }

        $linearize = function (float $channel): float {
            return $channel <= 0.04045
                ? $channel / 12.92
                : pow(($channel + 0.055) / 1.055, 2.4);
        };

        $red = $linearize(hexdec(substr($hex, 0, 2)) / 255);
        $green = $linearize(hexdec(substr($hex, 2, 2)) / 255);
        $blue = $linearize(hexdec(substr($hex, 4, 2)) / 255);

        return (0.2126 * $red) + (0.7152 * $green) + (0.0722 * $blue) > 0.5;
    }
}

if (!function_exists('strip_html')) {
    /**
     * Strips the given string from any HTML tags,
     * and convers breaks to new line among other stuff.
     *
     * @param string $string
     *
     * @return string
     */
    function strip_html(string $string): string
    {
        // Convert breaks to new line
        $string = str_replace(
            ['<br>', '<br />', '<br/>', '<br >'],
            "\\n",
            $string
        );

        // Convert nbsp to space
        $string = str_replace("\xc2\xa0", ' ', $string);

        // Remove control characters
        $string = preg_replace('~[[:cntrl:]]~', '', $string);

        // Strip any leftover tags
        $string = strip_tags($string);

        // Remove any newlines at the end
        $string = str_replace('\\n', "\n", $string);

        // Trim and return
        return trim($string);
    }
}

if (!function_exists('str_index')) {
    /**
     * Get the index of the string based on the first character.
     * If the character is an alphabet, then the index is equivalent
     * to the alphabet letter. Otherwise, the index is equivalent to `.`.
     *
     * `.` represents all non-alphabet characters.
     *
     * @param string $string
     *
     * @return string
     */
    function str_index(string $string): string
    {
        // Trim and get the first character
        $character = str($string)
            ->trim()
            ->charAt(0);

        // Index under '.' by default.
        $index = '.';

        if ($character) {
            $index = match(ctype_alpha($character)) {
                true => $character,
                false => '.'
            };
        }

        // Trim and return
        return $index;
    }
}

if (!function_exists('natural_sort_key')) {
    /**
     * Get a key that sorts the string with its numbers by value.
     *
     * @param string|null $string
     *
     * @return string|null
     */
    function natural_sort_key(?string $string): ?string
    {
        $key = str($string ?? '')->ascii()->lower()->trim()->value();

        if ($key === '') {
            return null;
        }

        return preg_replace_callback('/\d+/', fn (array $matches) => str_pad($matches[0], 20, '0', STR_PAD_LEFT), $key);
    }
}

if (!function_exists('parse_user_agent')) {
    /**
     * Parse the given user agent and return the components as an array.
     *
     * @param null|string $userAgent
     *
     * @return array
     */
    function parse_user_agent(?string $userAgent): array
    {
        $parsed = [
            'app_name' => null,
            'app_version' => null,
            'bundle' => null,
            'build' => null,
            'os' => null,
            'client_info' => null,
        ];

        if (!$userAgent || !mb_check_encoding($userAgent, 'UTF-8')) {
            return $parsed;
        }

        // Example input:
        // "Example App/1.0.0 (com.example.app; build:9999; macOS(Catalyst) 26.0.0) Client/1.0.0"
        $matches = [];

        if (!preg_match('/^(?<appName>[^\/]+)\/(?<version>\S+) \((?<meta>[^()]*(?:\([^()]*\)[^()]*)*)\)(?: (?<clientInfo>.+))?$/', $userAgent, $matches, PREG_UNMATCHED_AS_NULL)) {
            return $parsed;
        }

        // Split the meta-info: "com.example.app; build:9999; iOS 18.5.0"
        $metaParts = array_map('trim', explode(';', $matches['meta']));

        foreach ($metaParts as $part) {
            if (str_starts_with($part, 'build:')) {
                $parsed['build'] = substr($part, 6);
            } else if (str_starts_with($part, 'iOS') || str_starts_with($part, 'Android') || str_starts_with($part, 'macOS') || str_contains($part, 'Linux') || str_starts_with($part, 'Windows') || str_starts_with($part, 'watchOS')) {
                $parsed['os'] = $part;
            } else if ($part !== '') {
                $parsed['bundle'] = $part;
            }
        }

        $parsed['app_name'] = $matches['appName'];
        $parsed['app_version'] = $matches['version'];
        $parsed['client_info'] = $matches['clientInfo'];

        return array_map(function (?string $component): ?string {
            $component = trim($component ?? '');

            return $component !== '' ? $component : null;
        }, $parsed);
    }
}

if (!function_exists('appStore')) {
    /**
     * Get an App Store Server API client instance for the given environment.
     *
     * @param string|null $env
     *
     * @return AppStoreServerAPIClient
     */
    function appStore(?string $env = null): AppStoreServerAPIClient
    {
        return app(AppStoreService::class)->client($env);
    }
}

if (!function_exists('appStoreConnect')) {
    /**
     * Get an App Store Connect API client instance.
     *
     * @return AppStoreConnectService
     */
    function appStoreConnect(): AppStoreConnectService
    {
        return app(AppStoreConnectService::class);
    }
}

if (!function_exists('appStoreVerifier')) {
    /**
     * Get a StoreKit 2 signed-data verifier for the given environment.
     *
     * @param string|null $env
     *
     * @return SignedDataVerifier
     * @throws VerificationException
     */
    function appStoreVerifier(?string $env = null): SignedDataVerifier
    {
        $config = config('services.apple.store_kit');

        if ($env) {
            $environment = Environment::from($env);

            // Overwrite Xcode env receipts in production
            if ($environment === Environment::XCODE && app()->isProduction()) {
                $environment = Environment::PRODUCTION;
            }
        } else {
            $environment = app()->isProduction() ? Environment::PRODUCTION : Environment::SANDBOX;
        }

        $rootCerts = array_map(function (string $filename): string {
            $path = resource_path('certs/apple/' . $filename);
            $contents = @file_get_contents($path);

            if ($contents === false || $contents === '') {
                throw new AppleRootCertificateUnavailableException(sprintf(
                    'Apple root certificate "%s" is unreadable at %s.',
                    $filename,
                    $path,
                ));
            }

            return $contents;
        }, ['AppleRootCA-G2.cer', 'AppleRootCA-G3.cer']);

        return new SignedDataVerifier(
            rootCertificates: $rootCerts,
            enableOnlineChecks: true,
            environment: $environment,
            bundleId: $config['bundle_id'],
            appAppleId: $environment === Environment::PRODUCTION ? (int) config('app.ios.id') : null,
        );
    }
}

if (!function_exists('narrow_weekday')) {
    /**
     * Get the single letter naming the weekday of a date.
     *
     * @param Carbon $date
     * @return string
     */
    function narrow_weekday(Carbon $date): string
    {
        return (string) IntlDateFormatter::formatObject($date, 'ccccc', icu_locale());
    }
}

if (!function_exists('icon_sprite_paths')) {
    /**
     * Get the source path of every icon available in the sprite.
     *
     * @return array
     */
    function icon_sprite_paths(): array
    {
        static $paths;

        if ($paths !== null) {
            return $paths;
        }

        $paths = [];

        foreach (['symbols' => '', 'brands' => 'brands-', 'badges' => 'badges-'] as $directory => $prefix) {
            foreach (glob(public_path('images/' . $directory . '/*.svg')) as $path) {
                $paths[$prefix . basename($path, '.svg')] = $path;
            }
        }

        return $paths;
    }
}

if (!function_exists('icon_sprite_view_box')) {
    /**
     * Get the view box of an icon.
     *
     * @param string $name
     *
     * @return string
     */
    function icon_sprite_view_box(string $name): string
    {
        static $viewBoxes = [];

        if (isset($viewBoxes[$name])) {
            return $viewBoxes[$name];
        }

        $path = icon_sprite_paths()[$name] ?? null;

        if ($path === null) {
            return $viewBoxes[$name] = '';
        }

        preg_match('/<svg\b[^>]*viewBox="([^"]*)"/', file_get_contents($path), $matches);

        return $viewBoxes[$name] = $matches[1] ?? '';
    }
}

if (!function_exists('icon_sprite_url')) {
    /**
     * Get the versioned URL of the icon sprite.
     *
     * @return string
     */
    function icon_sprite_url(): string
    {
        static $url;

        return $url ??= Vite::isRunningHot()
            ? '/images/sprite.svg?v=' . hash_file('xxh3', public_path('images/sprite.svg'))
            : parse_url(Vite::asset('public/images/sprite.svg'), PHP_URL_PATH);
    }
}

if (!function_exists('versioned_asset')) {
    /**
     * Get the versioned URL of a public asset.
     *
     * @param string $path
     *
     * @return string
     */
    function versioned_asset(string $path): string
    {
        static $versions = [];

        $version = $versions[$path] ??= is_file(public_path($path)) ? hash_file('xxh3', public_path($path)) : '';

        return $version === '' ? asset($path) : asset($path) . '?v=' . $version;
    }
}

if (!function_exists('icon_sprite')) {
    /**
     * Render an icon as a reference into the sprite.
     *
     * @param string       $name
     * @param string|array $class
     * @param array        $attributes
     *
     * @return string
     */
    function icon_sprite(string $name, string|array $class = '', array $attributes = []): string
    {
        if (is_array($class)) {
            $attributes = $class;
            $class = '';
        }

        if (!isset(icon_sprite_paths()[$name])) {
            return (string) svg($name, $class, $attributes);
        }

        $sprite = icon_sprite_url();

        if ($class !== '') {
            $attributes['class'] = trim(($attributes['class'] ?? '') . ' ' . $class);
        }

        $attributes = ['viewBox' => icon_sprite_view_box($name)] + $attributes;

        $rendered = '';

        foreach ($attributes as $attribute => $value) {
            if (is_int($attribute)) {
                $rendered .= ' ' . $value;
                continue;
            }

            $rendered .= ' ' . $attribute . '="' . e($value) . '"';
        }

        return '<svg' . $rendered . '><use href="' . $sprite . '#' . $name . '"/></svg>';
    }
}

if (!function_exists('minutes_past_midnight')) {
    /**
     * Get the minutes past midnight of a wall-clock time.
     *
     * @param string|null $time
     * @return int|null
     */
    function minutes_past_midnight(?string $time): ?int
    {
        if (empty($time)) {
            return null;
        }

        $parts = explode(':', $time);

        if (count($parts) < 2) {
            return null;
        }

        [$hours, $minutes] = $parts;

        if (!ctype_digit($hours) || !ctype_digit($minutes)) {
            return null;
        }

        return ((int) $hours * 60) + (int) $minutes;
    }
}

if (!function_exists('canonical_url')) {
    /**
     * Returns the canonical address of a page at the list page the request opened.
     *
     * @param string $url
     *
     * @return string
     */
    function canonical_url(string $url): string
    {
        $query = request()->query();
        $page = filter_var($query['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);

        if ($page === false || array_keys($query) !== ['page']) {
            return $url;
        }

        return $url . '?page=' . $page;
    }
}
