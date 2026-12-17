<?php

use App\Http\Controllers\Web\StaffCatalogController;
use App\Http\Controllers\Web\StaffUserController;
use App\Livewire\Staff\LookupList;
use App\Http\Controllers\Web\SuggestionController;

Route::prefix('/staff')
    ->middleware(['auth'])
    ->name('staff')
    ->group(function () {
        Route::view('/', 'staff.index')
            ->middleware('can:use-staff-tools')
            ->name('.index');

        Route::view('/imports', 'staff.imports')
            ->middleware('can:edit-catalog')
            ->name('.imports');

        Route::get('/episode-counts', [StaffCatalogController::class, 'episodeCounts'])
            ->middleware('can:edit-catalog')
            ->name('.episode-counts');

        Route::view('/tv-ratings', 'staff.tv-ratings')
            ->middleware('can:edit-catalog')
            ->name('.tv-ratings');

        Route::get('/lookups/{kind}', [StaffCatalogController::class, 'lookups'])
            ->whereIn('kind', array_keys(LookupList::KINDS))
            ->middleware('can:edit-catalog')
            ->name('.lookups');

        Route::view('/review', 'staff.review')
            ->middleware('can:edit-catalog')
            ->name('.review');

        Route::get('/users/{user}', [StaffUserController::class, 'show'])
            ->name('.users.show');

        Route::get('/suggestions', [SuggestionController::class, 'index'])
            ->middleware('can:edit-catalog')
            ->name('.suggestions.index');

        Route::view('/deleted', 'staff.deleted')
            ->middleware('can:administer')
            ->name('.deleted');

        Route::view('/roles', 'staff.roles')
            ->middleware('can:manage-roles')
            ->name('.roles');
    });
