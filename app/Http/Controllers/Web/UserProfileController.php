<?php

namespace App\Http\Controllers\Web;

use App\Events\ModelViewed;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ProfileDecorations;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserProfileController extends Controller
{
    /**
     * Show a user's profile page.
     *
     * @param Request            $request
     * @param User               $user
     * @param ProfileDecorations $profileDecorations
     *
     * @return Application|Factory|View
     */
    public function show(Request $request, User $user, ProfileDecorations $profileDecorations): Application|Factory|View
    {
        ModelViewed::dispatch($user, $request->ip());

        $authUser = $request->user();
        $isOwner = $authUser !== null && $user->is($authUser);

        $user->load(['media', 'settings'])
            ->loadCount([
                'achievements',
                'followers',
                'following',
                'mediaRatings',
            ]);

        return view('profile.details', [
            'user' => $user,
            'profileTheme' => $user->settings?->profileTheme(),
            'isOwner' => $isOwner,
            'profileDecorations' => $isOwner ? $profileDecorations->choices() : [],
            'isBlocked' => $authUser !== null && $user->blockers()
                ->where('user_id', '=', $authUser->id)
                ->exists(),
            'isMuted' => $authUser?->hasMuted($user) ?? false,
            'isBlockedBy' => $authUser !== null && $user->hasBlocked($authUser),
            'isFollowed' => $authUser !== null && $user->followers()
                ->where('user_id', '=', $authUser->id)
                ->exists(),
        ]);
    }
}
