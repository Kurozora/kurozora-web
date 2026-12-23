<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MoveExploreCategoryRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'position' => ['bail', 'required', 'integer', 'min:0'],
        ];
    }
}
