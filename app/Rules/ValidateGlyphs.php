<?php

namespace App\Rules;

use App\Support\GlyphCatalog;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidateGlyphs implements ValidationRule
{
    /**
     * The text before it was edited.
     *
     * @var string|null
     */
    protected ?string $previousText;

    /**
     * Create a new rule instance.
     *
     * @param string|null $previousText
     */
    public function __construct(?string $previousText = null)
    {
        $this->previousText = $previousText;
    }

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
        $message = GlyphCatalog::refusal((string) $value, auth()->user(), $this->previousText);

        if ($message !== null) {
            $fail($message);
        }
    }
}
