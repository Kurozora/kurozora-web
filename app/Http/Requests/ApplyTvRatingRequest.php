<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApplyTvRatingRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'ids' => ['bail', 'required', 'array'],
            'tvRating' => ['bail', 'required'],
            'note' => ['bail', 'required', 'string'],
        ];
    }
}
