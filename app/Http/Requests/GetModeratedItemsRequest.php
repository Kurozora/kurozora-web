<?php

namespace App\Http\Requests;

class GetModeratedItemsRequest extends GetPaginatedRequest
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
        ]);
    }
}
