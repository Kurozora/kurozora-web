<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetStaffContentMatchesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'field' => ['bail', 'required', 'string', 'max:255'],
            'subjectKind' => ['bail', 'required', 'string', 'max:255'],
            'search' => ['bail', 'nullable', 'string', 'max:200'],
        ];
    }
}
