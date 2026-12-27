<?php

namespace App\Http\Requests;

use App\Models\UserMutedWord;
use Illuminate\Foundation\Http\FormRequest;

class MuteWordRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'word' => ['bail', 'required', 'string', 'max:' . UserMutedWord::MAX_LENGTH],
        ];
    }
}
