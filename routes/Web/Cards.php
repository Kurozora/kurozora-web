<?php

use App\Http\Controllers\Web\ShareCardController;

Route::get('/cards', [ShareCardController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('cards');
