<?php

namespace App\Rules;

use App\Models\Post;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidatePostAttachments implements DataAwareRule, ValidationRule
{
    /**
     * The values under validation.
     *
     * @var array
     */
    protected array $data = [];

    /**
     * Set the values under validation.
     *
     * @param array $data
     *
     * @return static
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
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
        $prefix = Str::beforeLast($attribute, 'content');
        $attachments = collect(['poll', 'card', 'board', 'recap'])
            ->filter(fn (string $name) => !empty(Arr::get($this->data, $prefix . $name)))
            ->count();

        if ($attachments + (Post::contentHasImages((string) $value) ? 1 : 0) > 1) {
            $fail(__('A post can have GIFs, a poll, a card, a tier list or a Re:CAP, but only one of them.'));
        }
    }
}
