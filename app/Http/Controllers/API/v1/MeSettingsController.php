<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Http\Resources\UserSettingResource;
use App\Models\UserSetting;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class MeSettingsController extends Controller
{
    /**
     * Returns the authenticated user's settings.
     *
     * @return JsonResponse
     */
    public function show(): JsonResponse
    {
        return JSONResult::success([
            'data' => [
                UserSettingResource::make($this->settings())
            ]
        ]);
    }

    /**
     * Updates the authenticated user's settings.
     *
     * @param UpdateSettingsRequest $request
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $data = $request->validated();
        $settings = $this->settings();

        if (array_key_exists('scrobbleThreshold', $data)) {
            $settings->scrobble_threshold = $data['scrobbleThreshold'];
        }

        if ($request->has('completesTitles')) {
            $settings->completes_titles = $request->boolean('completesTitles');
        }

        if ($request->has('danmakuEnabled')) {
            $settings->danmaku_enabled = $request->boolean('danmakuEnabled');
        }

        if (array_key_exists('danmakuSize', $data)) {
            $settings->danmaku_size = (int) $data['danmakuSize'];
        }

        if (array_key_exists('danmakuSpeed', $data)) {
            $settings->danmaku_speed = (int) $data['danmakuSpeed'];
        }

        if (array_key_exists('danmakuOpacity', $data)) {
            $settings->danmaku_opacity = (int) $data['danmakuOpacity'];
        }

        if (array_key_exists('segmentSkipMode', $data)) {
            $settings->segment_skip_mode = (int) $data['segmentSkipMode'];
        }

        if ($request->has('discordRichPresenceEnabled')) {
            $settings->discord_rich_presence_enabled = $request->boolean('discordRichPresenceEnabled');
        }

        if (array_key_exists('discordPresenceImage', $data)) {
            $settings->discord_presence_image = (int) $data['discordPresenceImage'];
        }

        if (array_key_exists('discordActivityName', $data)) {
            $settings->discord_activity_name = (int) $data['discordActivityName'];
        }

        if (array_key_exists('ratingStyle', $data)) {
            $settings->rating_style = (int) $data['ratingStyle'];
        }

        if ($request->has('episodePostsPromptEnabled')) {
            $settings->episode_posts_prompt_enabled = $request->boolean('episodePostsPromptEnabled');
        }

        if (array_key_exists('sidebarPins', $data)) {
            $settings->sidebar_pins = $data['sidebarPins'];
        }

        if (array_key_exists('profileTheme', $data)) {
            $settings->profile_theme = $this->profileTheme($data['profileTheme']);
        }

        $settings->save();

        return JSONResult::success([
            'data' => [
                UserSettingResource::make($settings)
            ]
        ]);
    }

    /**
     * Returns the identifier to store for the given profile theme.
     *
     * @param string|null $theme
     *
     * @return string|null
     * @throws AuthorizationException
     */
    protected function profileTheme(?string $theme): ?string
    {
        if ($theme === null) {
            return null;
        }

        $user = auth()->user();

        if (UserSetting::isPremiumProfileTheme($theme) && !($user->is_subscribed || $user->is_pro)) {
            throw new AuthorizationException(__('Premium platform themes are only available to pro and subscribed users.'));
        }

        return UserSetting::profileThemeIdentifierFrom($theme, $user);
    }

    /**
     * Returns the authenticated user's settings.
     *
     * @return UserSetting
     */
    protected function settings(): UserSetting
    {
        return auth()->user()
            ->settings()
            ->with(['discordConnection'])
            ->firstOrCreate();
    }
}
