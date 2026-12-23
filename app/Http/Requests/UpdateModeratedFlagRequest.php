<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateModeratedFlagRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'flag' => ['bail', 'required', 'string', 'max:50'],
            'isOn' => ['bail', 'required', 'boolean'],
        ];
    }
}
