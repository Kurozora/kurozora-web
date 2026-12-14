<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class LeaderboardController extends Controller
{
    /**
     * Show the users ranked by reputation.
     *
     * @return Application|Factory|View
     */
    public function reputation(): Application|Factory|View
    {
        return view('leaderboards.reputation');
    }
}
