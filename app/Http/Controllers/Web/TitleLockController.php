<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\FieldLock;
use App\Support\ContributionFormatter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class TitleLockController extends Controller
{
    /**
     * Show the locks on an anime.
     *
     * @param Anime $anime
     *
     * @return Application|Factory|View
     */
    public function index(Anime $anime): Application|Factory|View
    {
        $locks = FieldLock::onEntity($anime)->get();

        return view('anime.locks', [
            'anime' => $anime,
            'locks' => $locks,
            'formatter' => ContributionFormatter::forLocks($anime, $locks),
        ]);
    }
}
