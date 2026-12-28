<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchGifsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'query' => ['bail', 'required', 'string', 'max:100'],
            'limit' => ['bail', 'nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['bail', 'nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
