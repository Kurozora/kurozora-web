<?php

namespace App\Actions\Web\Profile;

use App\Contracts\Web\Profile\UpdatesUserPreferredTvRating;
use App\Enums\TvRating;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UpdateUserPreferredTvRating implements UpdatesUserPreferredTvRating
{
    /**
     * Validate and update the given user's profile information.
     *
     * @param User $user
     * @param array $input
     *
     * @return void
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        $rules = ['required', 'integer', 'not_in:0,1'];

        if ($input['tv_rating'] != -1) {
            $rules[] = Rule::in(TvRating::getValues());
        }

        Validator::make($input, [
            'tv_rating' => $rules,
        ])->validateWithBag('updatePreferredTvRating');

        $user->update([
            'tv_rating' => (int) $input['tv_rating']
        ]);
    }
}
