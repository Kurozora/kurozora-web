<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrendingGifsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'page' => ['bail', 'nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
