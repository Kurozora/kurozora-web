<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveStaffContentRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'values' => ['bail', 'sometimes', 'array'],
            'values.*' => ['nullable', 'string', 'max:65535'],
            'images' => ['bail', 'sometimes', 'array', 'max:20'],
            'images.*' => ['file'],
            'removedImages' => ['bail', 'sometimes', 'array'],
            'removedImages.*' => ['integer'],
            'imageOrder' => ['bail', 'sometimes', 'array'],
            'imageOrder.*' => ['integer'],
            'items' => ['bail', 'sometimes', 'nullable', 'array', 'max:500'],
            'items.*' => ['string', 'max:255'],
        ];
    }

    /**
     * The explore category items sent, or null when they weren't.
     *
     * @return string[]|null
     */
    public function items(): ?array
    {
        return $this->has('items') ? array_values((array) $this->validated('items', [])) : null;
    }
}
