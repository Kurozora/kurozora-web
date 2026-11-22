<?php

namespace App\Rules;

use App\Support\Media\ImageUploadTransformer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidateProfileImage implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param string                                       $attribute
     * @param mixed                                        $value
     * @param Closure(string): PotentiallyTranslatedString $fail
     *
     * @return void
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $user = auth()->user();
        $isProOrSubscribed = $user?->is_pro || $user?->is_subscribed;
        $rules = ['nullable', 'file', 'max:2048', 'mimes:' . implode(',', ImageUploadTransformer::acceptedExtensions())];

        $value = $value == 'null' ? null : $value;
        $imgValidator = Validator::make([$attribute => $value], [
            $attribute => $rules,
        ]);

        if ($imgValidator->fails()) {
            $fail($imgValidator->errors()->first());
            return;
        }

        if (!$isProOrSubscribed && $value instanceof UploadedFile && ImageUploadTransformer::isAnimated($value->getRealPath())) {
            $fail(__('Animated images are available with :x+ or Pro.', ['x' => config('app.name')]));
        }
    }
}
