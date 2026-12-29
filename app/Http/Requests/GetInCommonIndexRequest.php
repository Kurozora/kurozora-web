<?php

namespace App\Http\Requests;

class GetInCommonIndexRequest extends GetSearchIndexRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'compare' => ['bail', 'nullable', 'string', 'in:higher,alike,lower'],
        ];
    }
}
