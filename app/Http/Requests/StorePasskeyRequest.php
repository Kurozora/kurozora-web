<?php

namespace App\Http\Requests;

use App\Traits\Request\ReadsPasskeyCredential;
use Illuminate\Foundation\Http\FormRequest;

class StorePasskeyRequest extends FormRequest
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
        ]);
    }
}
