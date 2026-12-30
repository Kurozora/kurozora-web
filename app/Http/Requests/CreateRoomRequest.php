<?php

namespace App\Http\Requests;

use App\Enums\RoomAccess;
use App\Enums\RoomRemote;
use App\Models\Episode;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateRoomRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return static::roomRules();
    }

    /**
     * The rules of a new room.
     *
     * @return array
     */
    public static function roomRules(): array
    {
        return [
            'episode_id' => ['bail', 'required', 'string', Rule::exists(Episode::TABLE_NAME, 'public_id')],
            'access' => ['bail', 'required', 'integer', new EnumValue(RoomAccess::class, false)],
            'remote' => ['bail', 'required', 'integer', new EnumValue(RoomRemote::class, false)],
        ];
    }
}
