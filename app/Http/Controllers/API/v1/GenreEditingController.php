<?php

namespace App\Http\Controllers\API\v1;

use App\Models\Genre;

class GenreEditingController extends LookupEditingController
{
    /**
     * The model of the kind the controller edits.
     *
     * @var string
     */
    const string MODEL = Genre::class;
}
