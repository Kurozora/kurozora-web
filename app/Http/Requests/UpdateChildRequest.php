<?php

namespace App\Http\Requests;

use App\Enums\RatingStyle;
use App\Models\Language;
use App\Rules\ValidateTVRating;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class UpdateChildRequest extends FormRequest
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
            'preferredLanguage' => ['bail', 'string', 'exists:' . Language::TABLE_NAME . ',code'],
            'preferredTVRating' => ['bail', new ValidateTVRating],
            'preferredTimezone' => ['bail', 'timezone:all'],
            'ratingStyle' => ['bail', 'integer', new EnumValue(RatingStyle::class, false)],
        ];
    }
}
