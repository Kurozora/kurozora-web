<?php

namespace App\Http\Middleware;

use App\Services\AccountSwitcherService;
use Closure;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated as BaseRedirectIfAuthenticated;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated extends BaseRedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param Request                    $request
     * @param Closure(Request): Response $next
     * @param string                     ...$guards
     *
     * @return Response
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        if (app(AccountSwitcherService::class)->isAddingAccount()) {
            return $next($request);
        }

        return parent::handle($request, $next, ...$guards);
    }
}
