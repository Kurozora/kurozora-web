<?php

namespace App\Services;

use App\Models\PatreonConnection;
use Illuminate\Support\Facades\Http;

class PatreonService
{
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
     * @return string
     */
    public function freshAccessToken(PatreonConnection $connection): string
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
        PatreonConnection::query()->chunkById(100, function ($connections) {
            foreach ($connections as $connection) {
                $accessToken = $this->freshAccessToken($connection);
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
}
