<?php

namespace App\Support;

use App\Enums\ContributionFieldLocation;
use Closure;
use Illuminate\Database\Eloquent\Model;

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
     * The validation rules of a new value, or a closure returning them for an entity.
     *
     * @var array|Closure $rules
     */
    private array|Closure $rules = [];

    /**
     * The validation rules of each item in a list value.
     *
     * @var array $itemRules
     */
    private array $itemRules = [];

    /**
     * Turns a value into the text people read.
     *
     * @var ?Closure $displayer
     */
    private ?Closure $displayer = null;

    /**
     * What the field holds and the form its value takes.
     *
     * @var ?string $helpText
     */
    private ?string $helpText = null;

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
     * Show each value as the text the closure returns.
     *
     * @param Closure $displayer
     *
     * @return self
     */
    public function displayUsing(Closure $displayer): self
    {
        $this->displayer = $displayer;

        return $this;
    }

    /**
     * The value as people read it, when the field shows values its own way.
     *
     * @param mixed $value
     *
     * @return string|null
     */
    public function display(mixed $value): ?string
    {
        return $this->displayer === null ? null : ($this->displayer)($value);
    }

    /**
     * Explain the field to the people editing it.
     *
     * @param string $helpText
     *
     * @return self
     */
    public function help(string $helpText): self
    {
        $this->helpText = $helpText;

        return $this;
    }

    /**
     * What the field holds and the form its value takes.
     *
     * @return string|null
     */
    public function helpText(): ?string
    {
        return $this->helpText;
    }

    /**
     * Validate each new value with the rules.
     *
     * @param array|Closure $rules
     * @param array         $itemRules
     *
     * @return self
     */
    public function rules(array|Closure $rules, array $itemRules = []): self
    {
        $this->rules = $rules;
        $this->itemRules = $itemRules;

        return $this;
    }

    /**
     * The validation rules of a new value under the key.
     *
     * @param Model  $entity
     * @param string $key
     *
     * @return array
     */
    public function validationRules(Model $entity, string $key): array
    {
        $rules = [$key => $this->rules instanceof Closure ? ($this->rules)($entity) : $this->rules];

        if (!empty($this->itemRules)) {
            $rules[$key . '.*'] = $this->itemRules;
        }

        return $rules;
    }

    /**
     * Whether the field must always have a value.
     *
     * @param Model $entity
     *
     * @return bool
     */
    public function isRequired(Model $entity): bool
    {
        return in_array('required', $this->validationRules($entity, $this->key)[$this->key], true);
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
