<?php

namespace App\Http\Controllers\API\v1;

use App\Models\Platform;

class PlatformEditingController extends LookupEditingController
{
    /**
     * The model of the kind the controller edits.
     *
     * @var string
     */
    const string MODEL = Platform::class;
}
