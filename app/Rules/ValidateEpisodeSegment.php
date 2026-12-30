<?php

namespace App\Rules;

use App\Models\Episode;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidateEpisodeSegment implements DataAwareRule, ValidationRule
{
    /**
     * Whether the rule also runs on empty values.
     *
     * @var bool
     */
    public bool $implicit = true;

    /**
     * The episode whose stored time fills the one not being changed.
     *
     * @var Episode
     */
    protected Episode $episode;

    /**
     * The prefix of the start and end columns.
     *
     * @var string
     */
    protected string $prefix;

    /**
     * The values under validation.
     *
     * @var array
     */
    protected array $data = [];

    /**
     * Create a new rule for the segment stored under the given prefix.
     *
     * @param Episode $episode
     * @param string  $prefix
     */
    public function __construct(Episode $episode, string $prefix)
    {
        $this->episode = $episode;
        $this->prefix = $prefix;
    }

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
        [$start, $end] = array_map(
            fn (string $column) => array_key_exists($column, $this->data) ? $this->data[$column] : $this->episode->getAttribute($column),
            [$this->prefix . '_start', $this->prefix . '_end'],
        );

        if (blank($start) && blank($end)) {
            return;
        }

        if (blank($start) || blank($end)) {
            $fail(__('Fill in both the start and the end, or neither.'));
        } else if (is_numeric($start) && is_numeric($end) && $start >= $end) {
            $fail(__('The end must come after the start.'));
        }
    }
}
