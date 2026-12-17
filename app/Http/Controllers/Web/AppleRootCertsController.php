<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;

class AppleRootCertsController extends Controller
{
    /**
     * Check the Apple root certificates against their pins and apple.com.
     *
     * @return RedirectResponse
     */
    public function refresh(): RedirectResponse
    {
        Artisan::call('refresh:apple_root_certs');

        return back();
    }
}
