<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class StaffUserController extends Controller
{
    /**
     * Show a user's contributions with the staff tools for them.
     *
     * @param User $user
     *
     * @return Application|Factory|View
     */
    public function show(User $user): Application|Factory|View
    {
        $staffMember = auth()->user();
        abort_unless($staffMember?->can('edit-catalog') || $staffMember?->can('moderate'), 403);

        return view('staff.user', [
            'user' => $user,
        ]);
    }
}
