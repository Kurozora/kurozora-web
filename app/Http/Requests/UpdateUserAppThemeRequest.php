<?php

namespace App\Http\Requests;

use App\Enums\StatusBarStyle;
use App\Enums\VisualEffectViewStyle;
use App\Livewire\Staff\Content\AchievementForm;
use App\Models\AppTheme;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserAppThemeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            ...collect(AppTheme::COLOR_FIELDS)
                ->mapWithKeys(fn (string $field) => [$field => ['required', 'string', AchievementForm::COLOR_RULE]])
                ->all(),
            'ui_status_bar_style' => ['required', 'integer', new EnumValue(StatusBarStyle::class, false)],
            'ui_visual_effect_view' => ['required', 'integer', new EnumValue(VisualEffectViewStyle::class, false)],
        ];
    }
}
