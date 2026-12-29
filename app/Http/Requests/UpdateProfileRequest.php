<?php

namespace App\Http\Requests;

use App\Enums\Language;
use App\Enums\ProfileDecorationKind;
use App\Models\ProfileDecoration;
use App\Models\User;
use App\Rules\ValidateBannerImage;
use App\Rules\ValidateEmail;
use App\Rules\ValidateProfileImage;
use App\Rules\ValidateTVRating;
use App\Rules\ValidateUserBiography;
use App\Rules\ValidateUsername;
use App\Rules\ValidateUserSlug;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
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
            'username' => ['bail', new ValidateUserSlug],
            'email' => ['bail', new ValidateEmail, Rule::unique(User::TABLE_NAME)->ignore($this->user()->id)],
            'nickname' => ['bail', new ValidateUsername],
            'profileImage' => ['bail', new ValidateProfileImage],
            'bannerImage' => ['bail', new ValidateBannerImage],
            'profileDecoration' => ['bail', 'nullable', 'integer', Rule::exists(ProfileDecoration::TABLE_NAME, 'id')->where('kind', ProfileDecorationKind::ProfileImage)],
            'bannerDecoration' => ['bail', 'nullable', 'integer', Rule::exists(ProfileDecoration::TABLE_NAME, 'id')->where('kind', ProfileDecorationKind::Banner)],
            'biography' => ['bail', new ValidateUserBiography],
            'preferredLanguage' => ['bail', 'string', Rule::in(Language::codes())],
            'preferredTVRating' => ['bail', new ValidateTVRating],
            'preferredTimezone' => ['bail', 'timezone:all'],
        ];
    }
}
