<?php

namespace App\Livewire\Staff\Content;

use App\Enums\MediaCollection;
use App\Enums\StatusBarStyle;
use App\Enums\VisualEffectViewStyle;
use App\Livewire\Staff\RecordForm;
use App\Models\AppTheme;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class AppThemeForm extends RecordForm
{
    /**
     * Prepare the component.
     *
     * @param AppTheme|null $appTheme
     *
     * @return void
     */
    public function mount(?AppTheme $appTheme = null): void
    {
        $this->mountRecord($appTheme?->exists ? $appTheme : null);
    }

    /**
     * The sections of the form with their fields.
     *
     * @return array
     */
    public function sections(): array
    {
        $color = fn (string $name) => ['name' => $name, 'type' => 'color', 'default' => '#000000'];

        return [
            'general' => [
                'name' => __('General'),
                'fields' => [
                    'name' => ['name' => __('Name'), 'type' => 'text', 'placeholder' => __('Name the theme')],
                    'version' => ['name' => __('Version'), 'type' => 'text', 'placeholder' => __('Version number'), 'default' => '1.0', 'help' => __('Raise it after changing the colors, so the app offers people the update.')],
                    'ui_status_bar_style' => ['name' => __('Status Bar Style'), 'type' => 'select', 'isInteger' => true, 'isRequired' => true, 'default' => (string) StatusBarStyle::Default, 'options' => collect(StatusBarStyle::getInstances())->mapWithKeys(fn (StatusBarStyle $style) => [(string) $style->value => $style->description])->all()],
                    'ui_visual_effect_view' => ['name' => __('Blur Style'), 'type' => 'select', 'isInteger' => true, 'isRequired' => true, 'default' => (string) VisualEffectViewStyle::Light, 'options' => collect(VisualEffectViewStyle::getInstances())->mapWithKeys(fn (VisualEffectViewStyle $style) => [(string) $style->value => $style->description])->all()],
                ],
            ],
            'global' => [
                'name' => __('Global'),
                'fields' => array_map($color, $this->globalColors()),
            ],
            'table-view' => [
                'name' => __('Table View'),
                'fields' => array_map($color, $this->tableViewColors()),
            ],
        ];
    }

    /**
     * The color fields of the Global section and their names.
     *
     * @return string[]
     */
    private function globalColors(): array
    {
        return [
            'global_background_color' => __('Background Color'),
            'global_tinted_background_color' => __('Tinted Background Color'),
            'global_bar_tint_color' => __('Bar Tint Color'),
            'global_bar_title_text_color' => __('Bar Title Text Color'),
            'global_blur_background_color' => __('Blur Background Color'),
            'global_border_color' => __('Border Color'),
            'global_text_color' => __('Text Color'),
            'global_text_field_background_color' => __('Text Field Background Color'),
            'global_text_field_text_color' => __('Text Field Text Color'),
            'global_text_field_placeholder_text_color' => __('Text Field Placeholder Color'),
            'global_tint_color' => __('Tint Color'),
            'global_tinted_button_text_color' => __('Tinted Button Text Color'),
            'global_separator_color' => __('Separator Color'),
            'global_separator_color_light' => __('Light Separator Color'),
            'global_sub_text_color' => __('Sub Text Color'),
        ];
    }

    /**
     * The color fields of the Table View section and their names.
     *
     * @return string[]
     */
    private function tableViewColors(): array
    {
        return [
            'table_view_cell_background_color' => __('Background Color'),
            'table_view_cell_title_text_color' => __('Title Text Color'),
            'table_view_cell_sub_text_color' => __('Sub Text Color'),
            'table_view_cell_chevron_color' => __('Chevron Color'),
            'table_view_cell_selected_background_color' => __('Selected Background Color'),
            'table_view_cell_selected_title_text_color' => __('Selected Title Text Color'),
            'table_view_cell_selected_sub_text_color' => __('Selected Sub Text Color'),
            'table_view_cell_selected_chevron_color' => __('Selected Chevron Color'),
            'table_view_cell_action_default_color' => __('Action Default Color'),
        ];
    }

    /**
     * The validation rules of the values.
     *
     * @return array
     */
    public function valueRules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(AppTheme::TABLE_NAME, 'name')->ignore($this->record?->getKey()),
            ],
            'version' => ['required', 'string', 'max:255', 'regex:/^\d+(\.\d+)*$/'],
            'ui_status_bar_style' => ['required', 'in:' . implode(',', StatusBarStyle::getValues())],
            'ui_visual_effect_view' => ['required', 'in:' . implode(',', VisualEffectViewStyle::getValues())],
            ...collect([...$this->globalColors(), ...$this->tableViewColors()])
                ->map(fn () => ['required', 'string', AchievementForm::COLOR_RULE])
                ->all(),
        ];
    }

    /**
     * The model of the records the form edits.
     *
     * @return string
     */
    public function modelClass(): string
    {
        return AppTheme::class;
    }

    /**
     * The gate someone needs to use the form.
     *
     * @return string
     */
    public function gate(): string
    {
        return 'administer';
    }

    /**
     * The address of the page listing the records.
     *
     * @return string
     */
    public function indexURL(): string
    {
        return route('staff.content.index', 'app-themes');
    }

    /**
     * The address of a record's edit page.
     *
     * @param Model $record
     *
     * @return string
     */
    protected function editURL(Model $record): string
    {
        return route('staff.content.edit', ['app-themes', $record->getKey()]);
    }

    /**
     * The media collection of the record's images.
     *
     * @return string|null
     */
    public function imageCollection(): ?string
    {
        return MediaCollection::Screenshot;
    }

    /**
     * Whether the record needs an image.
     *
     * @return bool
     */
    public function isImageRequired(): bool
    {
        return true;
    }

    /**
     * The validation rules of each image added.
     *
     * @return array
     */
    public function imageRules(): array
    {
        return ['image', 'max:2048', AppTheme::SCREENSHOT_RULES];
    }

    /**
     * The name of the record's images.
     *
     * @return string
     */
    public function imagesName(): string
    {
        return __('Screenshots');
    }
}
