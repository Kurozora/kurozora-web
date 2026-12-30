<?php

namespace App\Http\Requests;

class ConnectToRoomRequest extends RoomPassRequest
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
            'socket_id' => ['bail', 'required', 'string', 'regex:/^\d+\.\d+$/'],
        ];
    }
}
