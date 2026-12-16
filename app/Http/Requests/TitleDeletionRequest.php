<?php

namespace App\Http\Requests;

use App\Traits\Request\ConfirmsIdentity;
use Illuminate\Foundation\Http\FormRequest;

class TitleDeletionRequest extends FormRequest
{
    use ConfirmsIdentity;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            ...$this->identityRules(),
            'note' => ['bail', 'required', 'string', 'max:1000'],
        ];
    }
}
