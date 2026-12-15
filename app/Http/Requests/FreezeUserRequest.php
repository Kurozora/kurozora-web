<?php

namespace App\Http\Requests;

use App\Enums\TimeoutDuration;
use App\Enums\TimeoutReason;
use App\Rules\ValidateCurrentPassword;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class FreezeUserRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'since' => ['bail', 'required', 'integer', 'min:0'],
            'note' => ['bail', 'required', 'string', 'max:1000'],
            'duration' => ['bail', 'required', 'integer', new EnumValue(TimeoutDuration::class, false)],
            'reason_key' => ['bail', 'required', 'integer', new EnumValue(TimeoutReason::class, false)],
            'password' => ['bail', 'required', new ValidateCurrentPassword],
        ];
    }
}
