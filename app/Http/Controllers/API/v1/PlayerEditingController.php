<?php

namespace App\Http\Controllers\API\v1;

use App\Models\Player;

class PlayerEditingController extends LookupEditingController
{
    /**
     * The model of the kind the controller edits.
     *
     * @var string
     */
    const string MODEL = Player::class;
}
