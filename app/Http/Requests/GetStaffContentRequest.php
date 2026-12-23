<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetStaffContentRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'search' => ['bail', 'nullable', 'string', 'max:200'],
            'page' => ['bail', 'nullable', 'integer', 'min:1'],
        ];
    }
}
