<?php

namespace App\Actions\Web;

use App\Contracts\DeletesLibraries;
use App\Enums\UserLibraryKind;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

class DeleteLibrary implements DeletesLibraries
{
    /**
     * Delete the given user.
     *
     * @param User  $user
     * @param array $input
     *
     * @return void
     */
    public function delete(User $user, array $input): void
    {
        Validator::make($input, [
            'library' => ['required', 'integer', 'in:' . implode(',', UserLibraryKind::getValues())],
        ])->validateWithBag('deleteUserLibrary');

        $kind = (int) $input['library'];

        $user->clearLibrary($kind);
        $user->clearFavorites($kind);
        $user->clearReminders($kind);
        $user->clearRatings($kind);
    }
}
