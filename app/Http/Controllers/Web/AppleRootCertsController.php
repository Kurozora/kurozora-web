<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AppleRootCertificateService;
use Illuminate\Http\RedirectResponse;

class AppleRootCertsController extends Controller
{
    /**
     * Check the Apple root certificates against their pins and apple.com.
     *
     * @param AppleRootCertificateService $appleRootCertificateService
     *
     * @return RedirectResponse
     */
    public function refresh(AppleRootCertificateService $appleRootCertificateService): RedirectResponse
    {
        $appleRootCertificateService->refresh();

        return back();
    }
}
