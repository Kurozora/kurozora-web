<?php

namespace App\Http\Requests;

class GetStaffLookupsRequest extends GetPaginatedRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'search' => ['bail', 'nullable', 'string', 'max:200'],
            'page' => ['bail', 'nullable', 'integer', 'min:1'],
        ]);
    }
}
