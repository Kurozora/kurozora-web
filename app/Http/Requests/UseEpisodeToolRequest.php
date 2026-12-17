<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UseEpisodeToolRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'options' => ['bail', 'nullable', 'array'],
            'options.count' => ['bail', 'nullable', 'integer'],
            'options.interval_days' => ['bail', 'nullable', 'integer'],
            'options.first_aired_at' => ['bail', 'nullable', 'string', 'max:19'],
            'options.from_number' => ['bail', 'nullable', 'integer'],
            'options.to_number' => ['bail', 'nullable', 'integer'],
            'options.days' => ['bail', 'nullable', 'integer'],
            'options.filler_kind' => ['bail', 'nullable', 'integer'],
            'options.field' => ['bail', 'nullable', 'string', 'max:50'],
            'options.value' => ['bail', 'nullable', 'integer'],
            'options.target' => ['bail', 'nullable', 'string', 'max:20'],
            'options.anime' => ['bail', 'nullable', 'integer'],
            'options.number' => ['bail', 'nullable', 'integer'],
        ] + ($this->isMethod('GET') ? [] : [
            'note' => ['bail', 'nullable', 'string', 'max:1000'],
        ]);
    }
}
