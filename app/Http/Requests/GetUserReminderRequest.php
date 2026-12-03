<?php

namespace App\Http\Requests;

use App\Enums\UserLibraryKind;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class GetUserReminderRequest extends FormRequest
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
            'library' => ['bail', 'integer', new EnumValue(UserLibraryKind::class, false)],
            'limit' => ['bail', 'integer', 'min:1', 'max:100']
        ];
    }
}
