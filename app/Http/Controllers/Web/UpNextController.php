<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Traits\Controller\ShowsSignedOutPage;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class UpNextController extends Controller
{
    use ShowsSignedOutPage;

    /**
     * Show the episodes to watch next.
     *
     * @return Application|Factory|View
     */
    public function episodes(): Application|Factory|View
    {
        if (!auth()->check()) {
            return $this->signedOutPage(
                title: __('Up-Next Episodes'),
                icon: 'play_circle',
                heading: __('No Episodes'),
                description: __('Up Next is only available to registered Kurozora users.'),
                appArgument: 'up-next/episodes',
            );
        }

        return view('up-next.episodes');
    }
}
