<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetDiscordMembersRequest extends FormRequest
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
        if (is_string($this->ids)) {
            $this->merge(['ids' => explode(',', $this->ids)]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'ids' => ['bail', 'required', 'array', 'max:100'],
            'ids.*' => ['bail', 'string', 'regex:/^\d{1,20}$/'],
        ];
    }
}
