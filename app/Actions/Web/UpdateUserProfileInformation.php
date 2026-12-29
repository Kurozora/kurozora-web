<?php

namespace App\Actions\Web;

use App\Contracts\UpdatesUserProfileInformation;
use App\Enums\MediaCollection;
use App\Enums\ProfileDecorationKind;
use App\Models\ProfileDecoration;
use App\Models\User;
use App\Rules\ValidateBannerImage;
use App\Rules\ValidateProfileImage;
use App\Rules\ValidateUserBiography;
use App\Rules\ValidateUsername;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileCannotBeAdded;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileDoesNotExist;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileIsTooBig;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information.
     *
     * @param User $user
     * @param array $input
     *
     * @return void
     * @throws FileDoesNotExist
     * @throws FileIsTooBig
     * @throws FileCannotBeAdded
     */
    public function update(User $user, array $input): void
    {
        $updatedAttributes = [];
        $rules = [
            'nickname' => ['required', new ValidateUsername],
            'biography' => ['bail', new ValidateUserBiography],
            'profileImage' => ['bail', new ValidateProfileImage],
            'bannerImage' => ['bail', new ValidateBannerImage],
            'profileDecoration' => ['bail', 'nullable', 'string', Rule::exists(ProfileDecoration::TABLE_NAME, 'slug')->where('kind', ProfileDecorationKind::ProfileImage)],
            'bannerDecoration' => ['bail', 'nullable', 'string', Rule::exists(ProfileDecoration::TABLE_NAME, 'slug')->where('kind', ProfileDecorationKind::Banner)],
        ];

        Validator::make($input, $rules)->validateWithBag('updateProfileInformation');

        if (isset($input['profileImage'])) {
            $user->updateImageMedia(MediaCollection::Profile(), $input['profileImage']->getRealPath());
        }

        if (isset($input['bannerImage'])) {
            $user->updateImageMedia(MediaCollection::Banner(), $input['bannerImage']->getRealPath());
        }

        if (isset($input['biography'])) {
            $updatedAttributes['biography'] = $input['biography'];
        }

        foreach (['profileDecoration' => 'profile_decoration_id', 'bannerDecoration' => 'banner_decoration_id'] as $field => $column) {
            if (array_key_exists($field, $input)) {
                $updatedAttributes[$column] = $input[$field] === null
                    ? null
                    : ProfileDecoration::where('slug', '=', $input[$field])->value('id');
            }
        }

        if ($input['nickname'] !== $user->username) {
            $updatedAttributes['username'] = $input['nickname'];
        }

        $user->update($updatedAttributes);
    }
}
