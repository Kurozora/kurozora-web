<?php

namespace App\Models;

use App\Enums\StatusBarStyle;
use App\Enums\VisualEffectViewStyle;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\View;

class UserAppTheme extends KModel
{
    use HasFactory;

    /**
     * What the identifiers of personal custom themes start with.
     *
     * @var string
     */
    const string IDENTIFIER_PREFIX = 'custom-';

    // Table name
    const string TABLE_NAME = 'user_app_themes';
    protected $table = self::TABLE_NAME;

    /**
     * The attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'ui_status_bar_style' => StatusBarStyle::class,
            'ui_visual_effect_view' => VisualEffectViewStyle::class,
        ];
    }

    /**
     * The user this personal custom theme belongs to.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The identifier that tells the theme apart from default and premium themes.
     *
     * @return string
     */
    public function identifier(): string
    {
        return self::IDENTIFIER_PREFIX . $this->id;
    }

    /**
     * The background, cell, and tint colors of the theme.
     *
     * @return array
     */
    public function previewColors(): array
    {
        return [
            'background' => $this->global_background_color,
            'cell' => $this->table_view_cell_background_color,
            'tint' => $this->global_tint_color,
        ];
    }

    /**
     * Generates the CSS string for the theme.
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
}
