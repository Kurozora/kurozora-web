<?php

namespace App\Services;

use App\Models\DiscordConnection;
use App\Models\User;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

class DiscordService
{
    /**
     * The number of minutes an authorization started in the app stays valid.
     *
     * @var int
     */
    private const int APP_AUTHORIZATION_LIFETIME_MINUTES = 10;

    /**
     * Returns the link to the Discord page where the user allows the connection from the app.
     *
     * @param User $user
     *
     * @return string
     */
    public function appAuthorizationURL(User $user): string
    {
        $state = Str::random(40);

        Cache::put($this->appAuthorizationCacheKey($state), $user->id, now()->addMinutes(self::APP_AUTHORIZATION_LIFETIME_MINUTES));

        return Socialite::driver('discord')
            ->redirectUrl(route('discord.callback'))
            ->stateless()
            ->with(['state' => $state])
            ->redirect()
            ->getTargetUrl();
    }

    /**
     * Whether the given state belongs to an authorization started in the app.
     *
     * @param string $state
     *
     * @return bool
     */
    public function isAppAuthorization(string $state): bool
    {
        return $state !== '' && Cache::has($this->appAuthorizationCacheKey($state));
    }

    /**
     * Connects the Discord account the user authorized from the app.
     *
     * @param User   $user
     * @param string $state
     *
     * @return void
     * @throws ValidationException
     */
    public function connectFromApp(User $user, string $state): void
    {
        if (Cache::pull($this->appAuthorizationCacheKey($state)) !== $user->id) {
            throw ValidationException::withMessages([
                'state' => __('Connecting Discord took too long. Please try again.'),
            ]);
        }

        try {
            $discordUser = Socialite::driver('discord')
                ->redirectUrl(route('discord.callback'))
                ->stateless()
                ->user();
        } catch (ClientException) {
            throw ValidationException::withMessages([
                'code' => __('Discord couldn’t be connected. Please try again.'),
            ]);
        }

        $this->connect($user, $discordUser);
    }

    /**
     * Connects the given Discord account to the user.
     *
     * @param User          $user
     * @param SocialiteUser $discordUser
     *
     * @return void
     * @throws ValidationException
     */
    public function connect(User $user, SocialiteUser $discordUser): void
    {
        $isConnectedElsewhere = DiscordConnection::where('discord_user_id', '=', $discordUser->getId())
            ->where('user_id', '!=', $user->id)
            ->exists();

        if ($isConnectedElsewhere) {
            throw ValidationException::withMessages([
                'discord' => __('This Discord account is already connected to another account.'),
            ]);
        }

        DiscordConnection::updateOrCreate([
            'user_id' => $user->id,
        ], [
            'discord_user_id' => $discordUser->getId(),
            'username' => $discordUser->getNickname(),
        ]);

        $user->unsetRelation('discordConnection');
    }

    /**
     * Disconnects the user's Discord account.
     *
     * @param User $user
     *
     * @return void
     */
    public function disconnect(User $user): void
    {
        $user->discordConnection()->delete();
        $user->unsetRelation('discordConnection');
    }

    /**
     * The cache key of an authorization started in the app.
     *
     * @param string $state
     *
     * @return string
     */
    private function appAuthorizationCacheKey(string $state): string
    {
        return 'discord.app-authorization.' . $state;
    }
}
