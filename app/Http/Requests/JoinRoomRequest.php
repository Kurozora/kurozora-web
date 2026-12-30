<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JoinRoomRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'nullable', 'string', 'max:50'],
            'public_key' => ['bail', 'required', 'string', 'regex:/^[A-Za-z0-9_-]{43}$/'],
        ];
    }
}
