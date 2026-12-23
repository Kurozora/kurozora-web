<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AnswerTimeoutAppealRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'response' => ['bail', 'required', 'string', 'max:2000'],
            'endsTimeout' => ['bail', 'required', 'boolean'],
        ];
    }

    /**
     * Get the custom messages for the validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'response.required' => __('Write a reply to the appeal.'),
        ];
    }
}
