<?php

namespace App\Http\Requests;

use App\Rules\ValidateCurrentPassword;
use Illuminate\Foundation\Http\FormRequest;

class RollbackUserRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'since' => ['bail', 'required', 'integer', 'min:0'],
            'note' => ['bail', 'required', 'string', 'max:1000'],
            'password' => ['bail', 'required', new ValidateCurrentPassword],
        ];
    }
}
