<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetLibraryTitlesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'part' => ['bail', 'integer', 'min:1'],
            'since' => ['bail', 'nullable', 'integer', 'min:1'],
        ];
    }
}
