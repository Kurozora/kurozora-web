<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\PatreonConnection;
use App\Models\User;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

class PatreonService
{
    /**
     * The number of minutes an authorization started in the app stays usable.
     *
     * @var int
     */
    private const int APP_AUTHORIZATION_LIFETIME_MINUTES = 10;

    /**
     * Returns the Patreon page where the user allows the app to connect their account.
     *
     * @param User $user
     *
     * @return string
     */
    public function appAuthorizationURL(User $user): string
    {
        $state = Str::random(40);

        Cache::put($this->appAuthorizationCacheKey($state), $user->id, now()->addMinutes(self::APP_AUTHORIZATION_LIFETIME_MINUTES));

        return Socialite::driver('patreon')
            ->redirectUrl(route('patreon.callback'))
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
     * Connects the Patreon account authorized in the app to the user.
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
                'state' => __('Connecting Patreon took too long. Please try again.'),
            ]);
        }

        try {
            $patreonUser = Socialite::driver('patreon')
                ->redirectUrl(route('patreon.callback'))
                ->stateless()
                ->user();
        } catch (ClientException) {
            throw ValidationException::withMessages([
                'code' => __('Patreon couldn’t be connected. Please try again.'),
            ]);
        }

        $this->connect($user, $patreonUser);
    }

    /**
     * Connects the given Patreon account to the user.
     *
     * @param User          $user
     * @param SocialiteUser $patreonUser
     *
     * @return void
     * @throws ValidationException
     */
    public function connect(User $user, SocialiteUser $patreonUser): void
    {
        $isConnectedElsewhere = PatreonConnection::where('patreon_user_id', '=', $patreonUser->getId())
            ->where('user_id', '!=', $user->id)
            ->exists();

        if ($isConnectedElsewhere) {
            throw ValidationException::withMessages([
                'patreon' => __('This Patreon account is already connected to another account.'),
            ]);
        }

        $isActivePatron = $this->isActivePatronOfOurCampaign($patreonUser->token);

        PatreonConnection::updateOrCreate([
            'user_id' => $user->id,
        ], [
            'patreon_user_id' => $patreonUser->getId(),
            'access_token' => $patreonUser->token,
            'refresh_token' => $patreonUser->refreshToken,
            'token_expires_at' => now()->addSeconds((int) $patreonUser->expiresIn),
            'is_active_patron' => $isActivePatron,
            'last_checked_at' => now(),
        ]);

        if ($isActivePatron) {
            $patron = Achievement::where('code', '=', 'patron')->first();

            if ($patron !== null) {
                app(AchievementService::class)->grant($user, $patron);
            }
        }
    }

    /**
     * Disconnects the user's Patreon account.
     *
     * @param User $user
     *
     * @return void
     */
    public function disconnect(User $user): void
    {
        $user->patreonConnection()->delete();
        $user->unsetRelation('patreonConnection');
    }

    /**
     * Whether the access token belongs to an active patron of our own campaign.
     *
     * @param string $accessToken
     *
     * @return bool
     */
    public function isActivePatronOfOurCampaign(string $accessToken): bool
    {
        $response = Http::withToken($accessToken)
            ->get('https://www.patreon.com/api/oauth2/v2/identity', [
                'include' => 'memberships.campaign',
                'fields[member]' => 'patron_status',
            ]);

        if (!$response->successful()) {
            return false;
        }

        $campaignID = (string) config('services.patreon.campaign_id');

        foreach ($response->json('included', []) as $included) {
            if (($included['type'] ?? null) !== 'member') {
                continue;
            }

            $relatedCampaignID = $included['relationships']['campaign']['data']['id'] ?? null;
            $patronStatus = $included['attributes']['patron_status'] ?? null;

            if ($relatedCampaignID === $campaignID && $patronStatus === 'active_patron') {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns the connection's current access token.
     *
     * @param PatreonConnection $connection
     *
     * @return string|null
     */
    public function freshAccessToken(PatreonConnection $connection): ?string
    {
        if ($connection->token_expires_at->isFuture()) {
            return $connection->access_token;
        }

        $response = Http::asForm()->post('https://www.patreon.com/api/oauth2/token', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $connection->refresh_token,
            'client_id' => config('services.patreon.client_id'),
            'client_secret' => config('services.patreon.client_secret'),
        ]);

        if (!$response->successful()) {
            return null;
        }

        $tokens = $response->json();

        $connection->update([
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'],
            'token_expires_at' => now()->addSeconds((int) $tokens['expires_in']),
        ]);

        return $connection->access_token;
    }

    /**
     * Rechecks every connected account's patron status.
     *
     * @return void
     */
    public function recheckAll(): void
    {
        PatreonConnection::with('user')->chunkById(100, function ($connections) {
            foreach ($connections as $connection) {
                $accessToken = $this->freshAccessToken($connection);

                if ($accessToken === null) {
                    continue;
                }

                $isActivePatron = $this->isActivePatronOfOurCampaign($accessToken);

                $connection->update([
                    'is_active_patron' => $isActivePatron,
                    'last_checked_at' => now(),
                ]);

                if ($isActivePatron) {
                    app(AchievementService::class)->evaluate($connection->user);
                }
            }
        });
    }

    /**
     * The cache key of the authorization with the given state.
     *
     * @param string $state
     *
     * @return string
     */
    private function appAuthorizationCacheKey(string $state): string
    {
        return 'patreon.app-authorization.' . $state;
    }
}
