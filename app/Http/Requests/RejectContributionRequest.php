<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectContributionRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'changes' => ['bail', 'nullable', 'array', 'max:100'],
            'changes.*' => ['bail', 'integer', 'min:1'],
            'note' => ['bail', 'required', 'string', 'max:1000'],
        ];
    }
}
