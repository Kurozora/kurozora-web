<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RoomPassRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'pass' => ['bail', 'required', 'string', 'max:4000'],
            'token' => ['bail', 'required', 'string', 'size:64'],
        ];
    }
}
