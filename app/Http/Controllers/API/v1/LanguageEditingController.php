<?php

namespace App\Http\Controllers\API\v1;

use App\Models\Language;

class LanguageEditingController extends LookupEditingController
{
    /**
     * The model of the kind the controller edits.
     *
     * @var string
     */
    const string MODEL = Language::class;
}
