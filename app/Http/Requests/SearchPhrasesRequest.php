<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchPhrasesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'query' => ['bail', 'required', 'string', 'min:2', 'max:100'],
            'limit' => ['bail', 'nullable', 'integer', 'min:1', 'max:20'],
        ];
    }
}
