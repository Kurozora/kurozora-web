<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StageSongLyricsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'lyrics' => ['bail', 'required', 'array'],
        ];
    }
}
