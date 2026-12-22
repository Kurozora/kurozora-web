<?php

namespace App\Rules;

use App\Exceptions\AppleMusicUnavailableException;
use App\Services\AppleMusicService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidateAppleMusicSong implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param string  $attribute
     * @param mixed   $value
     * @param Closure $fail
     *
     * @return void
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_numeric($value) || (int) $value < 1) {
            return;
        }

        try {
            $song = app(AppleMusicService::class)->catalogSong((int) $value);
        } catch (AppleMusicUnavailableException) {
            $fail(__('Apple Music couldn’t be reached to check this ID. Try again later.'));
            return;
        }

        if ($song === null) {
            $fail(__('Apple Music has no song with this ID.'));
        }
    }
}
