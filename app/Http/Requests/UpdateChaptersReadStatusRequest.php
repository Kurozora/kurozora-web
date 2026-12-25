<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateChaptersReadStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        if ($this->model_ids && is_string($this->model_ids)) {
            $this->merge(['model_ids' => explode(',', $this->model_ids)]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'model_id' => ['bail', 'required_without:model_ids', 'string'],
            'model_ids' => ['bail', 'required_without:model_id', 'array', 'max:500'],
            'model_ids.*' => ['bail', 'string'],
            'is_read' => ['bail', 'required', 'boolean'],
            // Whether the chapters before each one count too.
            'through' => ['bail', 'nullable', 'boolean'],
        ];
    }
}
