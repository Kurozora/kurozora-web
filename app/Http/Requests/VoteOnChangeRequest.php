<?php

namespace App\Http\Requests;

use App\Enums\ReviewVote;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class VoteOnChangeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'vote' => ['bail', 'required', 'integer', new EnumValue(ReviewVote::class, false)],
            'note' => ['bail', 'nullable', 'string', 'max:1000'],
        ];
    }
}
