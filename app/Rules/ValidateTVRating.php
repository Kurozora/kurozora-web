<?php

namespace App\Rules;

use App\Enums\TvRating;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Translation\PotentiallyTranslatedString;
use Illuminate\Validation\Rule;

class ValidateTVRating implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param Closure(string): PotentiallyTranslatedString $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $rules = ['integer', 'not_in:0,1'];

        if ($value != -1) {
            $rules[] = Rule::in(TvRating::getValues());
        }

        $tvRatingValidator = Validator::make([$attribute => $value], [
            $attribute => $rules,
        ]);

        if ($tvRatingValidator->fails()) {
            $fail($tvRatingValidator->errors()->first());
        }
    }
}
