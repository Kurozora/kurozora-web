<?php

use App\Http\Controllers\API\v1\EntryRandomController;
use App\Http\Controllers\API\v1\SongController;
use App\Http\Controllers\API\v1\SongDeletionController;
use App\Http\Controllers\API\v1\SongEditingController;
use App\Http\Controllers\API\v1\SongMergeController;

Route::prefix('/songs')
    ->name('.songs')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [SongController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::get('/random', [EntryRandomController::class, 'song'])
            ->middleware('auth.kurozora:optional')
            ->name('.random');

        Route::prefix('{song}')
            ->group(function () {
                Route::lookupEditing(SongEditingController::class);

                Route::middleware(['auth.kurozora', 'can:contribute'])
                    ->group(function () {
                        Route::get('/edit/lyrics', [SongEditingController::class, 'lyrics'])
                            ->name('.edit.lyrics');

                        Route::post('/edit/lyrics', [SongEditingController::class, 'stageLyrics'])
                            ->middleware('user.not-timed-out')
                            ->name('.edit.lyrics.stage');

                        Route::post('/edit/lyrics/convert', [SongEditingController::class, 'convertLyrics'])
                            ->name('.edit.lyrics.convert');

                        Route::get('/edit/lyrics/draft', [SongEditingController::class, 'lyricsDraft'])
                            ->name('.edit.lyrics.draft');

                        Route::post('/edit/lyrics/draft', [SongEditingController::class, 'keepLyricsDraft'])
                            ->middleware('throttle:api.lyrics.drafts')
                            ->name('.edit.lyrics.draft.keep');

                        Route::delete('/edit/lyrics/draft', [SongEditingController::class, 'removeLyricsDraft'])
                            ->name('.edit.lyrics.draft.destroy');

                        Route::delete('/edit/lyrics/{lyric}', [SongEditingController::class, 'removeStagedLyrics'])
                            ->name('.edit.lyrics.destroy');
                    });

                Route::middleware(['auth.kurozora', 'can:administer', 'user.not-timed-out'])
                    ->group(function () {
                        Route::get('/delete', [SongDeletionController::class, 'show'])
                            ->name('.delete.show');

                        Route::post('/delete', [SongDeletionController::class, 'delete'])
                            ->name('.delete');

                        Route::post('/delete/cancel', [SongDeletionController::class, 'cancel'])
                            ->name('.delete.cancel');

                        Route::post('/delete/approve', [SongDeletionController::class, 'approve'])
                            ->name('.delete.approve');

                        Route::post('/restore', [SongDeletionController::class, 'restore'])
                            ->withTrashed()
                            ->name('.restore');

                        Route::get('/merge', [SongMergeController::class, 'show'])
                            ->name('.merge.show');

                        Route::get('/merge/plan', [SongMergeController::class, 'plan'])
                            ->name('.merge.plan');

                        Route::post('/merge', [SongMergeController::class, 'merge'])
                            ->name('.merge');

                        Route::post('/merge/cancel', [SongMergeController::class, 'cancel'])
                            ->name('.merge.cancel');

                        Route::post('/merge/approve', [SongMergeController::class, 'approve'])
                            ->name('.merge.approve');

                        Route::post('/merge/undo', [SongMergeController::class, 'undo'])
                            ->withTrashed()
                            ->name('.merge.undo');
                    });

                Route::get('/', [SongController::class, 'view'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.view');

                Route::get('/anime', [SongController::class, 'anime'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.anime');

                Route::get('/games', [SongController::class, 'games'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.games');

                Route::get('/live-action', [SongController::class, 'liveActions'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.live-action');

                Route::get('/artists', [SongController::class, 'artists'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.artists');

                Route::prefix('rate')
                    ->middleware(['auth.kurozora', 'user.not-timed-out'])
                    ->group(function () {
                        Route::post('/', [SongController::class, 'rate'])
                            ->name('.rate');

                        Route::delete('/', [SongController::class, 'deleteRating'])
                            ->name('.delete-rating');
                    });

                Route::get('/reviews', [SongController::class, 'reviews'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.reviews');

                Route::get('/lyrics', [SongController::class, 'lyrics'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.lyrics');

                Route::post('/apple-music-id', [SongController::class, 'updateAppleMusicID'])
                    ->middleware(['auth.kurozora', 'can:administer'])
                    ->name('.apple-music-id');
            });
    });
