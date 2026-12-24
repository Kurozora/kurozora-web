<?php

namespace App\Providers\SocialiteProviders;

use SocialiteProviders\Patreon\Provider;

class PatreonProvider extends Provider
{
    /**
     * The scopes requested when connecting a Patreon account.
     *
     * @var array
     */
    protected $scopes = ['identity', 'identity.memberships', 'campaigns'];

    /**
     * Get the token URL for the provider.
     *
     * @return string
     * @see https://docs.patreon.com/
     */
    protected function getTokenUrl(): string
    {
        return 'https://www.patreon.com/api/oauth2/token';
    }
}
