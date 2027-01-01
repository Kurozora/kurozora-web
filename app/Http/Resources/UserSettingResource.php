<?php

namespace App\Http\Resources;

use App\Enums\RatingStyle;
use App\Enums\SegmentSkipMode;
use App\Models\UserSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserSettingResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var UserSetting $resource
     */
    public $resource;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        $danmakuLook = $this->resource->danmakuLook();

        return [
            'id' => (string) $this->resource->id,
            'type' => 'settings',
            'href' => route('api.me.settings', [], false),
            'attributes' => [
                'scrobbleThreshold' => (int) $this->resource->scrobble_threshold,
                'completesTitles' => $this->resource->completes_titles ?? true,
                'discordUserID' => $this->resource->discordConnection?->discord_user_id,
                'discordUsername' => $this->resource->discordConnection?->username,
                'discordRichPresenceEnabled' => (bool) $this->resource->discord_rich_presence_enabled,
                'discordPresenceImage' => (int) $this->resource->discord_presence_image,
                'discordActivityName' => (int) $this->resource->discord_activity_name,
                'ratingStyle' => (int) ($this->resource->rating_style?->value ?? RatingStyle::Standard),
                'episodePostsPromptEnabled' => $this->resource->episode_posts_prompt_enabled ?? true,
                'danmakuEnabled' => $this->resource->danmaku_enabled ?? true,
                'danmakuSize' => $danmakuLook['size'],
                'danmakuSpeed' => $danmakuLook['speed'],
                'danmakuOpacity' => $danmakuLook['opacity'],
                'segmentSkipMode' => (int) ($this->resource->segment_skip_mode ?? SegmentSkipMode::Button),
                'sidebarPins' => $this->resource->sidebar_pins,
                'profileTheme' => $this->resource->profile_theme,
            ],
        ];
    }
}
