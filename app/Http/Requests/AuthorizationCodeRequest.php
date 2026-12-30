<?php

namespace App\Http\Requests;

use App\Models\Session;
use Illuminate\Foundation\Http\FormRequest;

class AuthorizationCodeRequest extends FormRequest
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
        return array_merge([
            'code' => ['bail', 'required', 'string', 'max:128'],
            'code_verifier' => ['bail', 'required', 'string', 'min:43', 'max:128'],
        ], Session::platformRules());
    }
}
