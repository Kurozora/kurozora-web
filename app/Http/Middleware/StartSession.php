<?php

namespace App\Http\Middleware;

use App\Extensions\KDatabaseSessionHandler;
use DateTimeInterface;
use Illuminate\Session\Middleware\StartSession as BaseStartSession;

class StartSession extends BaseStartSession
{
    /**
     * Get the cookie lifetime in seconds.
     *
     * @return DateTimeInterface|int
     */
    protected function getCookieExpirationDate(): DateTimeInterface|int
    {
        if ($this->manager->driver()->has(auth()->guard('web')->getName())) {
            return now()->addMinutes(KDatabaseSessionHandler::SIGNED_IN_LIFETIME_MINUTES);
        }

        return parent::getCookieExpirationDate();
    }
}
