<?php

namespace App\Http\Requests;

use App\Enums\AppThemeDownloadKind;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class DownloadAppThemeRequest extends FormRequest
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
            'type' => ['bail', 'nullable', 'integer', new EnumValue(AppThemeDownloadKind::class, false)],
        ];
    }
}
