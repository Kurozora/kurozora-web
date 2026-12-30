<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetPollReleasesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'query' => ['bail', 'sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
