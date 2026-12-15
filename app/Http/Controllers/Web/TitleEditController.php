<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class TitleEditController extends Controller
{
    /**
     * Show the form for editing an anime.
     *
     * @param Anime $anime
     *
     * @return Application|Factory|View
     */
    public function edit(Anime $anime): Application|Factory|View
    {
        return view('anime.edit', [
            'anime' => $anime,
        ]);
    }
}
