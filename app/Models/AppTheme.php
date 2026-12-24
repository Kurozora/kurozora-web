<?php

namespace App\Models;

use App\Enums\AppThemeDownloadKind;
use App\Enums\MediaCollection;
use App\Enums\StatusBarStyle;
use App\Enums\VisualEffectViewStyle;
use App\Traits\InteractsWithMediaExtension;
use File;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\View;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class AppTheme extends KModel implements HasMedia
{
    use HasFactory,
        InteractsWithMedia,
        InteractsWithMediaExtension,
        Searchable,
        SoftDeletes;

    // Table name
    const string TABLE_NAME = 'app_themes';
    protected $table = self::TABLE_NAME;

    /**
     * The validation rules of a theme screenshot.
     *
     * @var string
     */
    const string SCREENSHOT_RULES = 'dimensions:min_width=375,min_height=667,max_width=1206,max_height=2622';

    /**
     * The color fields a theme needs to fully style the app.
     *
     * @var string[]
     */
    const array COLOR_FIELDS = [
        'global_background_color',
        'global_tinted_background_color',
        'global_bar_tint_color',
        'global_bar_title_text_color',
        'global_blur_background_color',
        'global_border_color',
        'global_text_color',
        'global_text_field_background_color',
        'global_text_field_text_color',
        'global_text_field_placeholder_text_color',
        'global_tint_color',
        'global_tinted_button_text_color',
        'global_separator_color',
        'global_separator_color_light',
        'global_sub_text_color',
        'table_view_cell_background_color',
        'table_view_cell_title_text_color',
        'table_view_cell_sub_text_color',
        'table_view_cell_chevron_color',
        'table_view_cell_selected_background_color',
        'table_view_cell_selected_title_text_color',
        'table_view_cell_selected_sub_text_color',
        'table_view_cell_selected_chevron_color',
        'table_view_cell_action_default_color',
    ];

    /**
     * Registers the media collections for the model.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::Screenshot);
    }

    /**
     * The starting colors for a new personal custom theme.
     *
     * @return array
     */
    public static function kurozoraDefaults(): array
    {
        $colors = json_decode(File::get(resource_path('themes/default.json')), true);

        return [
            ...$colors,
            'global_bar_tint_color' => $colors['global_background_color'],
            'global_bar_title_text_color' => $colors['global_text_color'],
            'global_text_field_background_color' => $colors['global_tinted_background_color'],
            'global_text_field_text_color' => $colors['global_text_color'],
            'global_text_field_placeholder_text_color' => $colors['global_sub_text_color'],
            'table_view_cell_title_text_color' => $colors['global_text_color'],
            'table_view_cell_sub_text_color' => $colors['global_sub_text_color'],
            'table_view_cell_chevron_color' => $colors['global_text_color'],
            'table_view_cell_selected_title_text_color' => $colors['global_text_color'],
            'table_view_cell_selected_sub_text_color' => $colors['global_sub_text_color'],
            'table_view_cell_selected_chevron_color' => $colors['global_text_color'],
            'table_view_cell_action_default_color' => $colors['global_tint_color'],
        ];
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        $appTheme = $this->toArray();
        $appTheme['letter'] = str_index($this->name);
        $appTheme['created_at'] = $this->created_at?->timestamp;
        $appTheme['updated_at'] = $this->updated_at?->timestamp;
        return $appTheme;
    }

    /**
     * Generates the plist string for the theme
     *
     * @return string
     */
    public function toPlist(): string
    {
        $view = View::make('themes.ios', [
            'theme' => $this
        ]);

        return $view->render();
    }

    /**
     * Generates the CSS string for the theme
     *
     * @return string
     */
    public function toCSS(): string
    {
        $view = View::make('themes.css', [
            'theme' => $this
        ]);

        return $view->render();
    }

    /**
     * Generates a response to download the theme as a file.
     *
     * @param AppThemeDownloadKind $downloadKind
     * @return \Illuminate\Http\Response
     */
    public function download(AppThemeDownloadKind $downloadKind): \Illuminate\Http\Response
    {
        // Name for the theme file
        $fileName = 'theme-' . $this->id . '.' . $downloadKind->getExtension();

        $content = match ($downloadKind->value) {
            AppThemeDownloadKind::CSS => $this->toCSS(),
            default => $this->toPlist(),
        };

        // Headers to return for the download
        $headers = [
            'Content-type'          => $downloadKind->getContentType(),
            'Content-Disposition'   => sprintf('attachment; filename="%s"', $fileName),
            'Content-Length'        => strlen($content)
        ];

        // Return the file
        return Response::make($content, 200, $headers);
    }

    /**
     * The status bar style of the theme.
     *
     * @return StatusBarStyle
     */
    public function getStatusBarStyleAttribute(): StatusBarStyle
    {
        return StatusBarStyle::fromValue((int) $this->ui_status_bar_style);
    }

    /**
     * The visual effect view style of the theme.
     *
     * @return VisualEffectViewStyle
     */
    public function getVisualEffectViewStyleAttribute(): VisualEffectViewStyle
    {
        return VisualEffectViewStyle::fromValue((int) $this->ui_visual_effect_view);
    }

    /**
     * The orderable properties.
     *
     * @return array[]
     */
    public static function webSearchOrders(): array
    {
        return [
            'name' => [
                'title' => __('Name'),
                'options' => [
                    'Default' => null,
                    'A-Z' => 'asc',
                    'Z-A' => 'desc',
                ],
                'selected' => null,
            ],
            'download_count' => [
                'title' => __('Download Count'),
                'options' => [
                    'Default' => null,
                    '0-9' => 'asc',
                    '9-0' => 'desc',
                ],
                'selected' => null,
            ],
            'version' => [
                'title' => __('Version'),
                'options' => [
                    'Default' => null,
                    '0-9' => 'asc',
                    '9-0' => 'desc',
                ],
                'selected' => null,
            ],
        ];
    }

    /**
     * The filterable properties.
     *
     * @return array[]
     */
    public static function webSearchFilters(): array
    {
        return [
            'download_count' => [
                'title' => __('Download Count'),
                'type' => 'number',
                'selected' => null,
            ],
            'version' => [
                'title' => __('Version'),
                'type' => 'string',
                'selected' => null,
            ],
            'ui_status_bar_style' => [
                'title' => __('Appearance'),
                'type' => 'select',
                'options' => VisualEffectViewStyle::asSelectArray(),
                'selected' => null,
            ],
        ];
    }
}
