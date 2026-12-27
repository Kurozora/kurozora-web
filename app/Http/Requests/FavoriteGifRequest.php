<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FavoriteGifRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'url' => ['bail', 'required', 'url:https', 'max:2048'],
            'description' => ['bail', 'nullable', 'string', 'max:255'],
        ];
    }
}
