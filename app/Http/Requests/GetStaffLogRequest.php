<?php

namespace App\Http\Requests;

class GetStaffLogRequest extends GetPaginatedRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'action' => ['bail', 'nullable', 'integer', 'min:0'],
            'username' => ['bail', 'nullable', 'string', 'max:200'],
            'page' => ['bail', 'nullable', 'integer', 'min:1'],
        ]);
    }
}
