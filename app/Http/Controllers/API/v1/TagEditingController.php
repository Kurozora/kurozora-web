<?php

namespace App\Http\Controllers\API\v1;

use App\Models\Tag;

class TagEditingController extends LookupEditingController
{
    /**
     * The model of the kind the controller edits.
     *
     * @var string
     */
    const string MODEL = Tag::class;
}
