<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApproveContributionRequest extends FormRequest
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
            'isConflictConfirmed' => ['bail', 'nullable', 'boolean'],
        ];
    }
}
