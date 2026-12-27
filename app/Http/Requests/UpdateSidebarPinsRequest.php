<?php

namespace App\Http\Requests;

use App\Enums\SidebarPinKind;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSidebarPinsRequest extends FormRequest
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
            'pins' => ['bail', 'present', 'array', 'list', 'max:100'],
            'pins.*.kind' => ['bail', 'required', 'integer', new EnumValue(SidebarPinKind::class, false)],
            'pins.*.key' => ['bail', 'required', 'string', 'max:255'],
            'pins.*.imageURL' => ['bail', 'nullable', 'url:http,https', 'max:1000'],
        ];
    }
}
