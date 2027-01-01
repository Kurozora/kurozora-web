<?php

namespace App\Http\Middleware;

use Closure;
use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Laravel\Sanctum\Exceptions\MissingAbilityException;

/*
 * This middleware checks the Kurozora user's authentication details before
 * going through with the request
 */
class CheckKurozoraUserAuthentication
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure $next
     * @param ?string $parameter
     * @return mixed
     * @throws Exception
     */
    public function handle(Request $request, Closure $next, ?string $parameter = null): mixed
    {
        // Check whether parameter value is valid
        if (!in_array($parameter, [null, 'optional'])) {
            throw new Exception('Middleware parameter value "' . $parameter . '" is not valid.');
        }

        // Continue with the request if the user exists
        if ($request->user()) {
            if ($this->exceedsAbilities($request)) {
                throw new MissingAbilityException('*');
            }

            return $next($request);
        }

        // Continue with the request if authentication is optional
        if ($parameter === 'optional') {
            return $next($request);
        }

        // Throw an exception when authentication required but missing
        throw new AuthorizationException(__('The request wasn’t accepted due to an issue with the bearer token or because it’s using incorrect authentication.'));
    }

    /**
     * Whether a token limited to certain abilities is used for another change.
     *
     * @param Request $request
     *
     * @return bool
     */
    private function exceedsAbilities(Request $request): bool
    {
        if ($request->isMethodSafe() || ($request->user()->currentAccessToken()?->can('*') ?? true)) {
            return false;
        }

        // A route naming its ability checks the token itself.
        return !collect($request->route()->gatherMiddleware())
            ->contains(fn (mixed $middleware) => is_string($middleware) && str_starts_with($middleware, 'ability:'));
    }
}
