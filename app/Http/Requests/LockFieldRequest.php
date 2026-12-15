<?php

namespace App\Http\Requests;

use App\Enums\LockScope;
use App\Rules\ValidateCurrentPassword;
use Illuminate\Foundation\Http\FormRequest;

class LockFieldRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'field' => ['nullable', 'string', 'max:255'],
            'blocks' => ['bail', 'required', 'integer', 'min:1', 'max:' . (LockScope::Importers | LockScope::Contributors)],
            'reason' => ['bail', 'required', 'string', 'max:255'],
            'password' => ['bail', 'required_without:field', 'nullable', new ValidateCurrentPassword],
        ];
    }
}
