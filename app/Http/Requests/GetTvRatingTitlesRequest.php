<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetTvRatingTitlesRequest extends FormRequest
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
            'year' => ['bail', 'nullable', 'digits:4'],
            'nsfw' => ['bail', 'nullable', 'boolean'],
            'tvRating' => ['bail', 'nullable', 'integer'],
        ];
    }
}
