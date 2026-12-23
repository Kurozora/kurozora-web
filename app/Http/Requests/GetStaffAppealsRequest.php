<?php

namespace App\Http\Requests;

class GetStaffAppealsRequest extends GetPaginatedRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'answered' => ['bail', 'nullable', 'boolean'],
        ]);
    }
}
