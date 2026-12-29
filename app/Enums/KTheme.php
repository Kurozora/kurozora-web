<?php declare(strict_types=1);

namespace App\Enums;

use App\Models\AppTheme;
use App\Models\UserAppTheme;
use BenSampo\Enum\Enum;
use File;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Throwable;

/**
 * @method static KTheme KUROZORA()
 * @method static KTheme DAY()
 * @method static KTheme NIGHT()
 * @method static KTheme GRASS()
 * @method static KTheme SKY()
 * @method static KTheme SAKURA()
 * @method static KTheme STRAW()
 * @method static KTheme OTHER()
 */
final class KTheme extends Enum
{
    const string KUROZORA = 'kurozora';
    const string DAY = 'day';
    const string NIGHT = 'night';
    const string GRASS = 'grass';
    const string SKY = 'sky';
    const string SAKURA = 'sakura';
    const string STRAW = 'straw';
    const string OTHER = 'other';

    /**
     * Get the default themes.
     *
     * @return KTheme[]
     */
    public static function defaultCases(): array
    {
        return [
            self::KUROZORA(),
            self::DAY(),
            self::NIGHT(),
            self::GRASS(),
            self::SKY(),
            self::SAKURA(),
            self::STRAW(),
        ];
    }

    /**
     * Get the identifier, name and CSS of each default theme.
     *
     * @return array
     * @throws Throwable
     */
    public static function defaultPayloads(): array
    {
        return array_map(fn (KTheme $theme) => $theme->payload(), self::defaultCases());
    }

    /**
     * Get the identifier, name and CSS of the theme.
     *
     * @return array
     * @throws Throwable
     */
    public function payload(): array
    {
        $payload = [
            'id' => $this->value,
            'name' => $this->stringValue(),
            'css' => $this->toCSS(),
        ];

        if ($this->value === self::NIGHT) {
            $payload['blackCSS'] = view('themes.css', [
                'theme' => json_decode(File::get(resource_path('themes/black.json'))),
            ])->render();
        }

        return $payload;
    }

    /**
     * Get the background, cell and tint colors of the theme's preview.
     *
     * @return array
     * @throws FileNotFoundException
     */
    public function previewColors(): array
    {
        $theme = $this->json();

        return [
            'background' => $theme->global_background_color,
            'cell' => $theme->table_view_cell_background_color,
            'tint' => $theme->global_tint_color,
        ];
    }

    /**
     * Get the background, cell, text and tint colors of the theme.
     *
     * @return array
     * @throws FileNotFoundException
     */
    public function colors(): array
    {
        $theme = $this->json();

        return [
            'background' => $theme->global_background_color,
            'cell' => $theme->table_view_cell_background_color,
            'text' => $theme->global_text_color,
            'secondaryText' => $theme->global_sub_text_color,
            'tint' => $theme->global_tint_color,
        ];
    }

    /**
     * Get the human-readable name of the theme.
     *
     * @return string
     */
    public function stringValue(): string
    {
        return match ($this->value) {
            self::KUROZORA => 'Kurozora',
            self::DAY => 'Day',
            self::NIGHT => 'Night',
            self::GRASS => 'Grass',
            self::SKY => 'Sky',
            self::SAKURA => 'Sakura',
            self::STRAW => 'Straw',
            default => '',
        };
    }

    /**
     * Get the theme's description.
     *
     * @param null|AppTheme $theme
     *
     * @return string
     */
    public function descriptionValue(?AppTheme $theme = null): string
    {
        return match ($this->value) {
            self::KUROZORA => __('The official :x theme.', ['x' => config('app.name')]),
            self::DAY => __('Rise and shine.'),
            self::NIGHT => __('Easy on the eyes.'),
            self::GRASS => __('Get off my lawn!'),
            self::SKY => __('Cloudless.'),
            self::SAKURA => __('In full bloom.'),
            self::STRAW => __('After the harvest.'),
            self::OTHER => $theme ? $this->formatDownloadCount($theme->download_count) : '',
        };
    }

    /**
     * Get the CSS color of the theme.
     *
     * @return string
     */
    public function colorValue(): string
    {
        return match ($this->value) {
            self::KUROZORA => '#353A50',
            self::DAY => '#FFFFFF',
            self::NIGHT => '#202020',
            self::GRASS => '#E5F0AC',
            self::SKY => '#CAF0FF',
            self::SAKURA => '#FFDCD2',
            self::STRAW => '#483E24',
            self::OTHER => 'transparent',
        };
    }

    /**
     * Get the images for the theme.
     *
     * @return string[]
     */
    public function imageValues(): array
    {
        return match ($this->value) {
            self::KUROZORA => [
                asset('images/themes/default/Screenshot_1.webp'),
                asset('images/themes/default/Screenshot_2.webp'),
                asset('images/themes/default/Screenshot_3.webp'),
            ],
            self::DAY => [
                asset('images/themes/day/Screenshot_1.webp'),
                asset('images/themes/day/Screenshot_2.webp'),
                asset('images/themes/day/Screenshot_3.webp'),
            ],
            self::NIGHT => [
                asset('images/themes/night/Screenshot_1.webp'),
                asset('images/themes/night/Screenshot_2.webp'),
                asset('images/themes/night/Screenshot_3.webp'),
            ],
            self::GRASS => [
                asset('images/themes/grass/Screenshot_1.webp'),
                asset('images/themes/grass/Screenshot_2.webp'),
                asset('images/themes/grass/Screenshot_3.webp'),
            ],
            self::SKY => [
                asset('images/themes/sky/Screenshot_1.webp'),
                asset('images/themes/sky/Screenshot_2.webp'),
                asset('images/themes/sky/Screenshot_3.webp'),
            ],
            self::SAKURA => [
                asset('images/themes/sakura/Screenshot_1.webp'),
                asset('images/themes/sakura/Screenshot_2.webp'),
                asset('images/themes/sakura/Screenshot_3.webp'),
            ],
            self::STRAW => [
                asset('images/themes/straw/Screenshot_1.webp'),
                asset('images/themes/straw/Screenshot_2.webp'),
                asset('images/themes/straw/Screenshot_3.webp'),
            ],
            self::OTHER => [],
        };
    }

    /**
     * Format download count for custom themes.
     *
     * @param int $count
     *
     * @return string
     */
    private function formatDownloadCount(int $count): string
    {
        return match ($count) {
            0 => __('New'),
            default => trans_choice('{1} :x Download|:x Downloads', $count, ['x' => $count])
        };
    }

    /**
     * Generates the CSS string for the theme.
     *
     * @return string
     * @throws Throwable
     */
    public function toCSS(): string
    {
        $view = view('themes.css', [
            'theme' => $this->json(),
        ]);

        return $view->render();
    }

    /**
     * Get the colors of the theme as a personal custom theme.
     *
     * @return UserAppTheme
     * @throws FileNotFoundException
     */
    public function toUserAppTheme(): UserAppTheme
    {
        return new UserAppTheme([
            'name' => $this->stringValue(),
            ...AppTheme::completeColors((array) $this->json()),
        ]);
    }

    /**
     * Get the theme as a json object.
     *
     * @return object
     * @throws FileNotFoundException
     */
    private function json(): object
    {
        $filePath = match ($this->value) {
            self::DAY => resource_path('themes/day.json'),
            self::NIGHT => resource_path('themes/night.json'),
            self::GRASS => resource_path('themes/grass.json'),
            self::SKY => resource_path('themes/sky.json'),
            self::SAKURA => resource_path('themes/sakura.json'),
            self::STRAW => resource_path('themes/straw.json'),
            default => resource_path('themes/default.json'),
        };

        return json_decode(File::get($filePath));
    }

    /**
     * Check if the given theme name matches this theme.
     *
     * @param string $theme
     *
     * @return bool
     */
    public function isEqual(string $theme): bool
    {
        return match ($this->value) {
            self::NIGHT => in_array($theme, [$this->stringValue(), 'Black']),
            default => $theme === $this->stringValue(),
        };
    }
}
