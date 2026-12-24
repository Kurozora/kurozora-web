<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\PatreonConnection;
use App\Services\AchievementService;
use App\Services\PatreonService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

class PatreonController extends Controller
{
    /**
     * Redirect the signed-in user to Patreon to connect their account.
     *
     * @return RedirectResponse
     */
    public function connect(): RedirectResponse
    {
        return Socialite::driver('patreon')->redirect();
    }

    /**
     * Handle Patreon's callback and store the connection.
     *
     * @param PatreonService $patreonService
     *
     * @return RedirectResponse|JsonResponse
     */
    public function callback(PatreonService $patreonService): RedirectResponse|JsonResponse
    {
        $patreonUser = Socialite::driver('patreon')->user();

        if (config('services.patreon.campaign_id') === null) {
            return $this->listCampaigns($patreonUser);
        }

        $isActivePatron = $patreonService->isActivePatronOfOurCampaign($patreonUser->token);

        PatreonConnection::updateOrCreate([
            'user_id' => auth()->id(),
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
                app(AchievementService::class)->grant(auth()->user(), $patron);
            }
        }

        return to_route('profile.settings.account')->with('success', __('Patreon connected.'));
    }

    /**
     * Lists the campaigns the connecting account owns.
     *
     * @param SocialiteUser $patreonUser
     *
     * @return JsonResponse
     */
    private function listCampaigns(SocialiteUser $patreonUser): JsonResponse
    {
        $response = Http::withToken($patreonUser->token)
            ->get('https://www.patreon.com/api/oauth2/v2/campaigns');

        return response()->json($response->json());
    }
}
