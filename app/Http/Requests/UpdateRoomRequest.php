<?php

namespace App\Http\Requests;

use App\Enums\RoomAccess;
use App\Enums\RoomRemote;
use BenSampo\Enum\Rules\EnumValue;

class UpdateRoomRequest extends RoomPassRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'access' => ['bail', 'sometimes', 'integer', new EnumValue(RoomAccess::class, false)],
            'remote' => ['bail', 'sometimes', 'integer', new EnumValue(RoomRemote::class, false)],
            'is_locked' => ['bail', 'sometimes', 'boolean'],
        ];
    }
}
