<?php

Route::prefix('/library')
    ->name('library')
    ->group(function () {
        Route::get('/', function (\Illuminate\Http\Request $request) {
            $user = auth()->user();

            return $user
                ? to_route('profile.anime.library', ['user' => $user] + $request->query())
                : to_route('animelist', $request->except('user'));
        })
            ->name('.index');
    });
