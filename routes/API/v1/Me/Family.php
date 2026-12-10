<?php

use App\Http\Controllers\API\v1\MeFamilyController;
use App\Models\User;

Route::prefix('/family')
    ->middleware('auth.kurozora')
    ->name('.family')
    ->group(function () {
        Route::get('/', [MeFamilyController::class, 'index'])
            ->name('.index');

        Route::post('/', [MeFamilyController::class, 'create'])
            ->can('create_child', User::class)
            ->name('.create');

        Route::post('/invite', [MeFamilyController::class, 'invite'])
            ->middleware('throttle:api.family.invite')
            ->can('create_child', User::class)
            ->name('.invite');

        Route::prefix('{user}')
            ->group(function () {
                Route::post('/update', [MeFamilyController::class, 'update'])
                    ->can('view_settings', 'user')
                    ->name('.update');

                Route::post('/disconnect', [MeFamilyController::class, 'disconnect'])
                    ->can('view_settings', 'user')
                    ->name('.disconnect');
            });
    });
