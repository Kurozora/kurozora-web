<?php

namespace App\Providers\SocialiteProviders;

use GuzzleHttp\RequestOptions;
use SocialiteProviders\Manager\OAuth2\AbstractProvider;
use SocialiteProviders\Manager\OAuth2\User;

class DiscordProvider extends AbstractProvider
{
    /**
     * The name of the provider.
     */
    public const string IDENTIFIER = 'DISCORD';

    /**
     * The permissions requested from Discord.
     *
     * @var array
     */
    protected $scopes = ['identify'];

    /**
     * The separator between permissions.
     *
     * @var string
     */
    protected $scopeSeparator = ' ';

    /**
     * Returns the link to the page that asks for permission.
     *
     * @param string $state
     *
     * @return string
     */
    protected function getAuthUrl($state): string
    {
        return $this->buildAuthUrlFromBase('https://discord.com/oauth2/authorize', $state);
    }

    /**
     * Returns the link that exchanges a code for a token.
     *
     * @return string
     */
    protected function getTokenUrl(): string
    {
        return 'https://discord.com/api/v10/oauth2/token';
    }

    /**
     * Returns the Discord user the token belongs to.
     *
     * @param string $token
     *
     * @return array
     */
    protected function getUserByToken($token): array
    {
        $response = $this->getHttpClient()->get('https://discord.com/api/v10/users/@me', [
            RequestOptions::HEADERS => [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer ' . $token,
            ],
        ]);

        return json_decode((string) $response->getBody(), true);
    }

    /**
     * Returns the user for the given Discord response.
     *
     * @param array $user
     *
     * @return User
     */
    protected function mapUserToObject(array $user): User
    {
        return (new User())->setRaw($user)->map([
            'id' => $user['id'],
            'nickname' => $user['username'],
            'name' => $user['global_name'] ?? $user['username'],
        ]);
    }
}
