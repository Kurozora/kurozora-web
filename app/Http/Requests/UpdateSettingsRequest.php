<?php

namespace App\Http\Requests;

use App\Enums\DiscordActivityName;
use App\Enums\DiscordPresenceImage;
use App\Enums\RatingStyle;
use App\Enums\SegmentSkipMode;
use App\Enums\SidebarPinKind;
use App\Models\UserSetting;
use BenSampo\Enum\Rules\EnumValue;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'scrobbleThreshold' => ['bail', 'integer', 'min:80', 'max:100'],
            'completesTitles' => ['bail', 'boolean'],
            'discordRichPresenceEnabled' => ['bail', 'boolean'],
            'episodePostsPromptEnabled' => ['bail', 'boolean'],
            'danmakuEnabled' => ['bail', 'boolean'],
            'danmakuSize' => ['bail', 'integer', 'min:50', 'max:200'],
            'danmakuSpeed' => ['bail', 'integer', 'min:50', 'max:200'],
            'danmakuOpacity' => ['bail', 'integer', 'min:20', 'max:100'],
            'segmentSkipMode' => ['bail', 'integer', new EnumValue(SegmentSkipMode::class, false)],
            'discordPresenceImage' => ['bail', 'integer', new EnumValue(DiscordPresenceImage::class, false)],
            'discordActivityName' => ['bail', 'integer', new EnumValue(DiscordActivityName::class, false)],
            'ratingStyle' => ['bail', 'integer', new EnumValue(RatingStyle::class, false)],
            'profileTheme' => ['bail', 'nullable', 'string', 'max:32', function (string $attribute, mixed $value, Closure $fail) {
                if (UserSetting::profileThemeIdentifierFrom($value, $this->user()) === null) {
                    $fail(__('Choose one of the listed themes.'));
                }
            }],
            'sidebarPins' => ['bail', 'array', 'list', 'max:100'],
            'sidebarPins.*.kind' => ['bail', 'required', 'integer', new EnumValue(SidebarPinKind::class, false)],
            'sidebarPins.*.itemID' => ['bail', 'required', 'string', 'max:64'],
            'sidebarPins.*.title' => ['bail', 'required', 'string', 'max:255'],
            'sidebarPins.*.imageURL' => ['bail', 'nullable', 'url:http,https', 'max:1000'],
        ];
    }
}
