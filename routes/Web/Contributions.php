<?php

Route::prefix('/contributions')
    ->middleware(['auth'])
    ->name('contributions')
    ->group(function () {
        Route::view('/review', 'contributions.review')
            ->middleware('can:review-contributions')
            ->name('.review');
    });
