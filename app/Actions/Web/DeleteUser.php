<?php

namespace App\Actions\Web;

use App\Contracts\DeletesUsers;
use App\Models\User;
use App\Services\EntitlementService;

class DeleteUser implements DeletesUsers
{
    /**
     * Delete the given user.
     *
     * @param User $user
     *
     * @return void
     */
    public function delete(User $user): void
    {
        $user->children()
            ->get()
            ->each(function (User $child) {
                $child->update([
                    'parent_id' => null,
                ]);

                EntitlementService::refreshFlags($child);
            });

        $user->tokens()->delete();
        $user->sessions()->delete();
        $user->pushSubscriptions()->delete();
        $user->notifications()->delete();
        $user->delete();
    }
}
