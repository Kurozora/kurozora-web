<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RevertChangeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'note' => ['bail', 'required', 'string', 'max:1000'],
        ];
    }
}
