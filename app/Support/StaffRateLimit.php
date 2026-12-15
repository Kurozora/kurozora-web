<?php

namespace App\Support;

use App\Enums\StaffLimit;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

final class StaffRateLimit
{
    /**
     * Count an action against the staff member's limit.
     *
     * @param User $user
     * @param int  $limit
     *
     * @return void
     * @throws TooManyRequestsHttpException
     */
    public static function hit(User $user, int $limit): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        $staffLimit = StaffLimit::fromValue($limit);
        $windows = array_filter([
            'minute' => [$staffLimit->perMinute(), 60],
            'day' => [$staffLimit->perDay(), 86400],
        ], fn (array $window) => $window[0] !== null);

        foreach ($windows as $name => [$maxAttempts]) {
            $key = self::key($user, $staffLimit, $name);

            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $retryAfter = max(RateLimiter::availableIn($key), 1);

                RateLimiter::attempt($key . ':alerted', 1, function () use ($user, $staffLimit, $name, $maxAttempts) {
                    OwnerAlert::sendNow('A staff rate limit refused an action.', [
                        'user' => $user->username . ' (ID: ' . $user->id . ')',
                        'limit' => $staffLimit->key,
                        'allowed' => $maxAttempts . ' a ' . $name,
                    ]);
                }, $retryAfter);

                throw new TooManyRequestsHttpException($retryAfter, $staffLimit->refusalMessage());
            }
        }

        foreach ($windows as $name => [, $decaySeconds]) {
            RateLimiter::hit(self::key($user, $staffLimit, $name), $decaySeconds);
        }
    }

    /**
     * The rate limiter key of one window of the staff member's limit.
     *
     * @param User       $user
     * @param StaffLimit $staffLimit
     * @param string     $window
     *
     * @return string
     */
    private static function key(User $user, StaffLimit $staffLimit, string $window): string
    {
        return 'staff-limit:' . $staffLimit->value . ':' . $window . ':' . $user->id;
    }
}
