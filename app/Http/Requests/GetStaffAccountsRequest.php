<?php

namespace App\Http\Requests;

class GetStaffAccountsRequest extends GetPaginatedRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'search' => ['bail', 'nullable', 'string', 'max:255'],
            'unconfirmed' => ['bail', 'nullable', 'boolean'],
        ]);
    }
}
