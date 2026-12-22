<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class KeepSongLyricDraftRequest extends FormRequest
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
            'amID' => ['bail', 'nullable', 'integer', 'min:1'],
        ];
    }
}
