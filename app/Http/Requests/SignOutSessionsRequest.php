<?php

namespace App\Http\Requests;

use App\Traits\Request\ConfirmsIdentity;
use Illuminate\Foundation\Http\FormRequest;

class SignOutSessionsRequest extends FormRequest
{
    use ConfirmsIdentity;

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
            ...$this->identityRules(),
            'identities' => ['bail', 'required', 'string'],
        ];
    }
}
