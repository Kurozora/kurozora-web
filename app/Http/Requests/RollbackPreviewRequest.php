<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RollbackPreviewRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'since' => ['bail', 'required', 'integer', 'min:0'],
        ];
    }
}
