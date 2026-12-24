<?php

namespace App\Http\Resources;

use App\Models\UserAppTheme;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserAppThemeResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var UserAppTheme $resource
     */
    public $resource;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->resource->id,
            'type' => 'user-themes',
            'attributes' => [
                'name' => $this->resource->name,
                'uiStatusBarStyle' => $this->resource->ui_status_bar_style,
                'uiVisualEffectView' => $this->resource->ui_visual_effect_view,

                'globalBackgroundColor' => $this->resource->global_background_color,
                'globalTintedBackgroundColor' => $this->resource->global_tinted_background_color,
                'globalBarTintColor' => $this->resource->global_bar_tint_color,
                'globalBarTitleTextColor' => $this->resource->global_bar_title_text_color,
                'globalBlurBackgroundColor' => $this->resource->global_blur_background_color,
                'globalBorderColor' => $this->resource->global_border_color,
                'globalTextColor' => $this->resource->global_text_color,
                'globalTextFieldBackgroundColor' => $this->resource->global_text_field_background_color,
                'globalTextFieldTextColor' => $this->resource->global_text_field_text_color,
                'globalTextFieldPlaceholderTextColor' => $this->resource->global_text_field_placeholder_text_color,
                'globalTintColor' => $this->resource->global_tint_color,
                'globalTintedButtonTextColor' => $this->resource->global_tinted_button_text_color,
                'globalSeparatorColor' => $this->resource->global_separator_color,
                'globalSeparatorColorLight' => $this->resource->global_separator_color_light,
                'globalSubTextColor' => $this->resource->global_sub_text_color,

                'tableViewCellBackgroundColor' => $this->resource->table_view_cell_background_color,
                'tableViewCellTitleTextColor' => $this->resource->table_view_cell_title_text_color,
                'tableViewCellSubTextColor' => $this->resource->table_view_cell_sub_text_color,
                'tableViewCellChevronColor' => $this->resource->table_view_cell_chevron_color,
                'tableViewCellSelectedBackgroundColor' => $this->resource->table_view_cell_selected_background_color,
                'tableViewCellSelectedTitleTextColor' => $this->resource->table_view_cell_selected_title_text_color,
                'tableViewCellSelectedSubTextColor' => $this->resource->table_view_cell_selected_sub_text_color,
                'tableViewCellSelectedChevronColor' => $this->resource->table_view_cell_selected_chevron_color,
                'tableViewCellActionDefaultColor' => $this->resource->table_view_cell_action_default_color,
            ]
        ];
    }
}
