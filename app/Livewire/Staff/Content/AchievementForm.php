<?php

namespace App\Livewire\Staff\Content;

use App\Enums\MediaCollection;
use App\Livewire\Staff\RecordForm;
use App\Models\Achievement;
use Illuminate\Database\Eloquent\Model;

class AchievementForm extends RecordForm
{
    /**
     * The rule a color value follows.
     *
     * @var string
     */
    const string COLOR_RULE = 'regex:/^#([0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/';

    /**
     * Prepare the component.
     *
     * @param Achievement|null $achievement
     *
     * @return void
     */
    public function mount(?Achievement $achievement = null): void
    {
        $this->mountRecord($achievement?->exists ? $achievement : null);
    }

    /**
     * The sections of the form with their fields.
     *
     * @return array
     */
    public function sections(): array
    {
        return [
            'general' => [
                'name' => __('General'),
                'fields' => [
                    'name' => ['name' => __('Name'), 'type' => 'text', 'placeholder' => __('Name the achievement')],
                    'description' => ['name' => __('Description'), 'type' => 'textarea', 'placeholder' => __('What someone did to earn it')],
                    'is_unlockable' => ['name' => __('Unlockable'), 'type' => 'toggle', 'help' => __('Whether everyone sees it as one to earn. When off, only the people who have it see it.')],
                ],
            ],
            'colors' => [
                'name' => __('Colors'),
                'fields' => [
                    'background_color' => ['name' => __('Background Color'), 'type' => 'color', 'default' => '#000000'],
                    'text_color' => ['name' => __('Text Color'), 'type' => 'color', 'default' => '#FFFFFF'],
                ],
            ],
        ];
    }

    /**
     * The validation rules of the values.
     *
     * @return array
     */
    protected function valueRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_unlockable' => ['boolean'],
            'background_color' => ['required', 'string', self::COLOR_RULE],
            'text_color' => ['required', 'string', self::COLOR_RULE],
        ];
    }

    /**
     * The model of the records the form edits.
     *
     * @return string
     */
    protected function modelClass(): string
    {
        return Achievement::class;
    }

    /**
     * The gate someone needs to use the form.
     *
     * @return string
     */
    protected function gate(): string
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
        return route('staff.content.index', 'achievements');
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
        return route('staff.content.edit', ['achievements', $record->getKey()]);
    }

    /**
     * The media collection of the record's images.
     *
     * @return string|null
     */
    protected function imageCollection(): ?string
    {
        return MediaCollection::Symbol;
    }

    /**
     * Whether the record has one image at most.
     *
     * @return bool
     */
    protected function isSingleImage(): bool
    {
        return true;
    }

    /**
     * The name of the record's images.
     *
     * @return string
     */
    public function imagesName(): string
    {
        return __('Symbol');
    }
}
