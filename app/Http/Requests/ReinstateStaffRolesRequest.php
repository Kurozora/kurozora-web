<?php

namespace App\Http\Requests;

use App\Rules\ValidateCurrentPassword;
use Illuminate\Foundation\Http\FormRequest;

class ReinstateStaffRolesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'password' => ['bail', 'required', new ValidateCurrentPassword],
        ];
    }
}
