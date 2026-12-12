<?php

namespace App\Http\Requests;

use App\Models\Session;
use App\Rules\ValidateProfileImage;
use App\Traits\Request\ReadsPasskeyCredential;
use Illuminate\Foundation\Http\FormRequest;

class CreatePasskeyAccountRequest extends FormRequest
{
    use ReadsPasskeyCredential;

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
        return array_merge($this->credentialRules(), [
            'name' => ['bail', 'required', 'string', 'max:255'],
            'profileImage' => ['bail', new ValidateProfileImage],
        ], Session::platformRules());
    }
}
