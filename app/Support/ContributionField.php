<?php

namespace App\Support;

use App\Enums\ContributionFieldLocation;
use Closure;

final class ContributionField
{
    /**
     * The key changes to the field are recorded under.
     *
     * @var string $key
     */
    public readonly string $key;

    /**
     * The column or translated attribute holding the value.
     *
     * @var string $attribute
     */
    public readonly string $attribute;

    /**
     * The name people see for the field.
     *
     * @var string $name
     */
    public readonly string $name;

    /**
     * Where the value is stored.
     *
     * @var int $location
     */
    public readonly int $location;

    /**
     * The highest risk of changing the field.
     *
     * @var int $risk
     */
    public readonly int $risk;

    /**
     * Decides the risk of a change from its old and new values.
     *
     * @var ?Closure $riskResolver
     */
    private ?Closure $riskResolver = null;

    /**
     * Brings a value into the form history records it.
     *
     * @var ?Closure $normalizer
     */
    private ?Closure $normalizer = null;

    /**
     * The values that stand for no value.
     *
     * @var array $placeholders
     */
    private array $placeholders = [];

    /**
     * The model or enum the value is shown by the name of.
     *
     * @var ?string $namedBy
     */
    private ?string $namedBy = null;

    /**
     * The model column the value matches.
     *
     * @var string $namedByKey
     */
    private string $namedByKey = 'id';

    /**
     * Build a field.
     *
     * @param string $key
     * @param string $attribute
     * @param string $name
     * @param int    $location
     * @param int    $risk
     */
    private function __construct(string $key, string $attribute, string $name, int $location, int $risk)
    {
        $this->key = $key;
        $this->attribute = $attribute;
        $this->name = $name;
        $this->location = $location;
        $this->risk = $risk;
    }

    /**
     * A field stored in a column of the model's table.
     *
     * @param string $column
     * @param string $name
     * @param int    $risk
     *
     * @return self
     */
    public static function column(string $column, string $name, int $risk): self
    {
        return new self($column, $column, $name, ContributionFieldLocation::Column, $risk);
    }

    /**
     * A field stored per locale in the model's translations.
     *
     * @param string $attribute
     * @param string $name
     * @param int    $risk
     *
     * @return self
     */
    public static function translation(string $attribute, string $name, int $risk): self
    {
        return new self('translations.*.' . $attribute, $attribute, $name, ContributionFieldLocation::Translation, $risk);
    }

    /**
     * Decide the risk of each change from its old and new values.
     *
     * @param Closure $resolver
     *
     * @return self
     */
    public function riskUsing(Closure $resolver): self
    {
        $this->riskResolver = $resolver;

        return $this;
    }

    /**
     * Bring each value into one form before it's compared and recorded.
     *
     * @param Closure $normalizer
     *
     * @return self
     */
    public function normalizeUsing(Closure $normalizer): self
    {
        $this->normalizer = $normalizer;

        return $this;
    }

    /**
     * The value in the form history records it.
     *
     * @param mixed $value
     *
     * @return mixed
     */
    public function normalize(mixed $value): mixed
    {
        if (is_string($value)) {
            $value = trim(str_replace(["\r\n", "\r"], "\n", $value));
        }

        if ($this->normalizer === null || $value === null) {
            return $value;
        }

        return ($this->normalizer)($value);
    }

    /**
     * Treat the values as no value.
     *
     * @param array $placeholders
     *
     * @return self
     */
    public function placeholders(array $placeholders): self
    {
        $this->placeholders = $placeholders;

        return $this;
    }

    /**
     * Whether the value carries no information.
     *
     * @param mixed $value
     *
     * @return bool
     */
    public function isEmpty(mixed $value): bool
    {
        if ($value === null || $value === '' || $value === []) {
            return true;
        }

        foreach ($this->placeholders as $placeholder) {
            if (is_scalar($value) && (string) $value === (string) $placeholder) {
                return true;
            }
        }

        return false;
    }

    /**
     * Show the value by the name of the matching model or enum.
     *
     * @param string $class
     * @param string $key
     *
     * @return self
     */
    public function namesFrom(string $class, string $key = 'id'): self
    {
        $this->namedBy = $class;
        $this->namedByKey = $key;

        return $this;
    }

    /**
     * The model or enum the value is shown by the name of.
     *
     * @return string|null
     */
    public function namedBy(): ?string
    {
        return $this->namedBy;
    }

    /**
     * The model column the value matches.
     *
     * @return string
     */
    public function namedByKey(): string
    {
        return $this->namedByKey;
    }

    /**
     * The risk of changing the value.
     *
     * @param mixed $oldValue
     * @param mixed $newValue
     *
     * @return int
     */
    public function riskFor(mixed $oldValue, mixed $newValue): int
    {
        if ($this->riskResolver === null) {
            return $this->risk;
        }

        return ($this->riskResolver)($oldValue, $newValue);
    }
}
