<?php

namespace App\Http\Controllers\API\v1;

use App\Models\Song;

class SongEditingController extends LookupEditingController
{
    /**
     * The model of the kind the controller edits.
     *
     * @var string
     */
    const string MODEL = Song::class;
}
