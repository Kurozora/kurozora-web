<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartCatalogImportRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'values' => ['bail', 'nullable', 'array'],
        ];
    }
}
