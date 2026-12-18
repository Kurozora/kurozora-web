<?php

namespace App\Casts;

use App\Support\PartialDate;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class AsPartialDate implements CastsAttributes
{
    /**
     * Whether each read builds the date from the stored parts again.
     *
     * @var bool
     */
    public bool $withoutObjectCaching = true;

    /**
     * The prefix of the year, month and day columns.
     *
     * @var string
     */
    protected string $prefix;

    /**
     * Create a new cast for the columns with the given prefix.
     *
     * @param string $prefix
     */
    public function __construct(string $prefix)
    {
        $this->prefix = $prefix;
    }

    /**
     * Transform the stored parts into a partial date.
     *
     * @param Model  $model
     * @param string $key
     * @param mixed  $value
     * @param array  $attributes
     *
     * @return PartialDate|null
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?PartialDate
    {
        $part = fn (string $name) => isset($attributes[$this->prefix . '_' . $name]) ? (int) $attributes[$this->prefix . '_' . $name] : null;

        return PartialDate::fromParts($part('year'), $part('month'), $part('day'));
    }

    /**
     * Transform a partial date into its stored parts.
     *
     * @param Model  $model
     * @param string $key
     * @param mixed  $value
     * @param array  $attributes
     *
     * @return array
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value !== null && !$value instanceof PartialDate) {
            throw new InvalidArgumentException('The ' . $key . ' attribute takes a ' . PartialDate::class . '.');
        }

        return [
            $this->prefix . '_year' => $value?->year,
            $this->prefix . '_month' => $value?->month,
            $this->prefix . '_day' => $value?->day,
        ];
    }
}
