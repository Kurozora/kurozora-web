<?php

namespace App\Http\Middleware;

use App\Models\Session;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;

class SessionAttributes
{
    /**
     * Records the platform and device of the session a remembered browser was signed back in with.
     *
     * @param Request $request
     * @param Closure(Request): (Response|RedirectResponse) $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next): mixed
    {
        $guard = auth()->guard('web');
        $user = $guard->user();

        if ($user !== null && $guard->viaRemember()) {
            $request->session()->save();

            $session = Session::firstWhere('id', $request->session()->getId());

            if ($session !== null) {
                $user->createBrowserSessionAttributes($session);
            }
        }

        // A leftover remember cookie would undo signing this session out from another device.
        if ($user !== null && $request->hasCookie($guard->getRecallerName())) {
            Cookie::queue(Cookie::forget($guard->getRecallerName()));
        }

        return $next($request);
    }
}
