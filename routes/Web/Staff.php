<?php

use App\Http\Controllers\Web\Auth\ImpersonateController;
use App\Http\Controllers\Web\StaffCatalogController;
use App\Http\Controllers\Web\StaffContentController;
use App\Http\Controllers\Web\StaffUserController;
use App\Livewire\Staff\ContentList;
use App\Livewire\Staff\LookupList;
use App\Livewire\Staff\ModerationList;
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

        Route::view('/reports', 'staff.reports')
            ->middleware('can:moderate')
            ->name('.reports');

        Route::view('/appeals', 'staff.appeals')
            ->middleware('can:moderate')
            ->name('.appeals');

        Route::get('/moderation/{kind}', [StaffCatalogController::class, 'moderation'])
            ->whereIn('kind', array_keys(ModerationList::KINDS))
            ->middleware('can:moderate')
            ->name('.moderation');

        Route::get('/lookups/{kind}', [StaffCatalogController::class, 'lookups'])
            ->whereIn('kind', array_keys(LookupList::KINDS))
            ->middleware('can:edit-catalog')
            ->name('.lookups');

        Route::prefix('/content/{kind}')
            ->whereIn('kind', array_keys(ContentList::KINDS))
            ->middleware('can:use-staff-tools')
            ->name('.content')
            ->group(function () {
                Route::get('/', [StaffContentController::class, 'index'])
                    ->name('.index');

                Route::get('/new', [StaffContentController::class, 'create'])
                    ->name('.create');

                Route::get('/{id}', [StaffContentController::class, 'edit'])
                    ->whereNumber('id')
                    ->name('.edit');
            });

        Route::view('/log', 'staff.log')
            ->middleware('can:administer')
            ->name('.log');

        Route::view('/reconciliation', 'staff.reconciliation')
            ->middleware('can:manage-store')
            ->name('.reconciliation');

        Route::view('/review', 'staff.review')
            ->middleware('can:edit-catalog')
            ->name('.review');

        Route::get('/users/{user}', [StaffUserController::class, 'show'])
            ->name('.users.show');

        Route::post('/users/{user}/impersonate', [ImpersonateController::class, 'startImpersonating'])
            ->middleware('can:impersonate')
            ->name('.users.impersonate');

        Route::view('/users', 'staff.users')
            ->middleware('can:use-staff-tools')
            ->name('.users.index');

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
