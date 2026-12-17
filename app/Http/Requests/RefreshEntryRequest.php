<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RefreshEntryRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'sources' => ['bail', 'required', 'array', 'max:10'],
            'sources.*' => ['bail', 'required', 'string', 'max:50'],
        ];
    }
}
