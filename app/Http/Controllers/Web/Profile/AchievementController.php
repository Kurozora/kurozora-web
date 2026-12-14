<?php

namespace App\Http\Controllers\Web\Profile;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\User;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class AchievementController extends Controller
{
    /**
     * Show a user's achievements.
     *
     * @param User $user
     *
     * @return Application|Factory|View
     */
    public function index(User $user): Application|Factory|View
    {
        return view('profile.achievements', [
            'user' => $user,
            'hasAchievements' => Achievement::achievedByUser($user)->exists(),
        ]);
    }
}
