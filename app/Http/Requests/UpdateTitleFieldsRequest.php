<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTitleFieldsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'values' => ['bail', 'required', 'array'],
            'seenValues' => ['bail', 'present', 'array'],
            'note' => ['nullable', 'string', 'max:1000'],
            'sourceURL' => ['nullable', 'url:http,https', 'max:2048'],
        ];
    }
}
