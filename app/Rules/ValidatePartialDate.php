<?php

namespace App\Rules;

use App\Support\PartialDate;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidatePartialDate implements DataAwareRule, ValidationRule
{
    /**
     * Whether the rule also runs on empty values.
     *
     * @var bool
     */
    public bool $implicit = true;

    /**
     * The entity whose stored parts fill the parts not being changed.
     *
     * @var Model
     */
    protected Model $entity;

    /**
     * The prefix of the year, month and day columns.
     *
     * @var string
     */
    protected string $prefix;

    /**
     * Whether the date can be in the future.
     *
     * @var bool
     */
    protected bool $allowsFuture;

    /**
     * The values under validation.
     *
     * @var array
     */
    protected array $data = [];

    /**
     * Create a new rule for the date stored under the given prefix.
     *
     * @param Model  $entity
     * @param string $prefix
     * @param bool   $allowsFuture
     */
    public function __construct(Model $entity, string $prefix, bool $allowsFuture = false)
    {
        $this->entity = $entity;
        $this->prefix = $prefix;
        $this->allowsFuture = $allowsFuture;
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
        $columns = [$this->prefix . '_year', $this->prefix . '_month', $this->prefix . '_day'];
        $changedColumns = array_values(array_filter($columns, fn (string $column) => array_key_exists($column, $this->data)));

        if ($attribute !== ($changedColumns[0] ?? $attribute)) {
            return;
        }

        $parts = [];

        foreach ($columns as $column) {
            $part = array_key_exists($column, $this->data) ? $this->data[$column] : $this->entity->getAttribute($column);

            if ($part !== null && $part !== '' && !is_numeric($part)) {
                return;
            }

            $parts[] = $part === null || $part === '' ? null : (int) $part;
        }

        [$year, $month, $day] = $parts;

        if ($day !== null && $month === null) {
            $fail(__('Pick a month for this day.'));
        } else if ($day !== null && !checkdate($month, $day, $year ?? PartialDate::LEAP_YEAR)) {
            $fail(__('This day doesn’t exist in that month.'));
        } else if (!$this->allowsFuture && new PartialDate($year, $month, $day)->earliest()?->isFuture()) {
            $fail(__('This date is in the future.'));
        }
    }
}
