<?php

namespace App\Http\Requests;

use App\Rules\ValidateCurrentPassword;
use Illuminate\Foundation\Http\FormRequest;

class TitleDeletionRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'note' => ['bail', 'required', 'string', 'max:1000'],
            'password' => ['bail', 'required', new ValidateCurrentPassword],
        ];
    }
}
