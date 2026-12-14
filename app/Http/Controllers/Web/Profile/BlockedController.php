<?php

namespace App\Http\Controllers\Web\Profile;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BlockedController extends Controller
{
    /**
     * Show the accounts a user has blocked.
     *
     * @param Request $request
     * @param User    $user
     *
     * @return Application|Factory|View
     */
    public function index(Request $request, User $user): Application|Factory|View
    {
        abort_if($user->id !== $request->user()?->id, 403);

        return view('profile.blocked', [
            'user' => $user,
            'hasBlockedUsers' => $user->blockedModels()->exists(),
        ]);
    }

    /**
     * Show the accounts the signed-in user has blocked beside the settings list.
     *
     * @param Request $request
     *
     * @return Application|Factory|View
     */
    public function settings(Request $request): Application|Factory|View
    {
        $user = $request->user();

        return view('profile.settings.blocked', [
            'user' => $user,
            'hasBlockedUsers' => $user->blockedModels()->exists(),
        ]);
    }
}
