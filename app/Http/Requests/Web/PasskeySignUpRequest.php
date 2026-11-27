<?php

namespace App\Http\Requests\Web;

use App\Rules\ValidateEmail;
use App\Rules\ValidateUsername;
use Illuminate\Foundation\Http\FormRequest;

class PasskeySignUpRequest extends FormRequest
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
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'username'          => ['bail', 'required', new ValidateUsername],
            'email'             => ['bail', 'required', new ValidateEmail(['must-be-available' => true])],
            'hasLocalLibrary'   => ['bail', 'nullable', 'boolean'],
        ];
    }
}
