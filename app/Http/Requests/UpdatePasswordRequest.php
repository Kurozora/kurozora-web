<?php

namespace App\Http\Requests;

use App\Rules\ValidatePassword;
use App\Traits\Request\ConfirmsIdentity;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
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
        return array_merge($this->identityRules(), [
            'new_password' => ['bail', 'required', new ValidatePassword, 'confirmed'],
        ]);
    }
}
