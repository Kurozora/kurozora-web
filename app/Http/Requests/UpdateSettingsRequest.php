<?php

namespace App\Http\Requests;

use App\Enums\DiscordActivityName;
use App\Enums\DiscordPresenceImage;
use App\Enums\RatingStyle;
use BenSampo\Enum\Rules\EnumValue;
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
            'discordRichPresenceEnabled' => ['bail', 'boolean'],
            'discordPresenceImage' => ['bail', 'integer', new EnumValue(DiscordPresenceImage::class, false)],
            'discordActivityName' => ['bail', 'integer', new EnumValue(DiscordActivityName::class, false)],
            'ratingStyle' => ['bail', 'integer', new EnumValue(RatingStyle::class, false)],
        ];
    }
}
