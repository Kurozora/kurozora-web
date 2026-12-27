<?php

namespace App\Actions\Web\Auth;

use App\Helpers\SignInRateLimiter;
use App\Services\AccountSwitcherService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AttemptToAuthenticate
{
    /**
     * The login rate limiter instance.
     *
     * @var SignInRateLimiter
     */
    protected SignInRateLimiter $limiter;

    /**
     * The account switcher service.
     *
     * @var AccountSwitcherService
     */
    protected AccountSwitcherService $accountSwitcherService;

    /**
     * Create a new controller instance.
     *
     * @param SignInRateLimiter      $limiter
     * @param AccountSwitcherService $accountSwitcherService
     *
     * @return void
     */
    public function __construct(SignInRateLimiter $limiter, AccountSwitcherService $accountSwitcherService)
    {
        $this->limiter = $limiter;
        $this->accountSwitcherService = $accountSwitcherService;
    }

    /**
     * Handle the incoming request.
     *
     * @param Request $request
     * @param callable $next
     * @return mixed
     */
    public function handle(Request $request, callable $next): mixed
    {
        if (auth()->attemptWhen(
            $request->only('email', 'password'),
            function () {
                $this->accountSwitcherService->leaveCurrentAccount();

                return true;
            }
        )) {
            return $next($request);
        }

        $this->throwFailedAuthenticationException($request);
    }

    /**
     * Throw a failed authentication validation exception.
     *
     * @param Request $request
     * @return void
     *
     * @throws ValidationException
     */
    protected function throwFailedAuthenticationException(Request $request): void
    {
        $this->limiter->increment($request);

        throw ValidationException::withMessages([
            'email' => [__('auth.failed')],
        ]);
    }

    /**
     * Fire the failed authentication attempt event with the given arguments.
     *
     * @param Request $request
     * @return void
     */
    protected function fireFailedEvent(Request $request): void
    {
        event(new Failed('web', null, [
            'email' => $request->email,
            'password' => $request->password,
        ]));
    }
}
