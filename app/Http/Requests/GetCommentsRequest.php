<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetCommentsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'limit' => ['bail', 'integer', 'min:1', 'max:100'],
            'sort' => ['bail', 'nullable', 'string', 'in:position,recent,likes'],
            'from' => ['bail', 'nullable', 'integer', 'min:0'],
            'to' => ['bail', 'nullable', 'integer', 'min:0'],
        ];
    }
}
