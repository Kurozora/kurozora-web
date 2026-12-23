<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Rules\ValidateCurrentPassword;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeStaffRolesRequest extends FormRequest
{
    /**
     * Prepare the data for validation.
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['roles' => []]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'roles' => ['present', 'array'],
            'roles.*' => ['integer', Rule::in([UserRole::Moderator, UserRole::Editor, UserRole::Admin])],
            'password' => ['bail', 'required', new ValidateCurrentPassword],
        ];
    }
}
