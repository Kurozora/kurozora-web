<?php

namespace App\Extensions;

use App\Support\ScheduleFilter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Laravel\Scout\Builder;
use Laravel\Scout\Engines\MeilisearchEngine;
use Meilisearch\Client as Meilisearch;
use Meilisearch\Exceptions\CommunicationException;
use Meilisearch\Exceptions\TimeOutException;

class KMeilisearchEngine extends MeilisearchEngine
{
    /**
     * Whether Meilisearch transport failures are logged and swallowed instead of thrown.
     *
     * @var bool
     */
    protected bool $toleratesOutage;

    /**
     * Create a new Meilisearch engine instance.
     *
     * @param Meilisearch $meilisearch
     * @param bool        $softDelete
     * @param bool        $toleratesOutage
     */
    public function __construct(Meilisearch $meilisearch, bool $softDelete = false, bool $toleratesOutage = false)
    {
        parent::__construct($meilisearch, $softDelete);

        $this->toleratesOutage = $toleratesOutage;
    }

    /**
     * Update the given model in the index.
     *
     * @param Collection $models
     *
     * @return void
     * @throws CommunicationException
     * @throws TimeOutException
     */
    public function update($models): void
    {
        $this->tolerateOutage(fn () => parent::update($models));
    }

    /**
     * Remove the given model from the index.
     *
     * @param Collection $models
     *
     * @return void
     * @throws CommunicationException
     * @throws TimeOutException
     */
    public function delete($models): void
    {
        $this->tolerateOutage(fn () => parent::delete($models));
    }

    /**
     * Run an index write, swallowing transport failures when tolerance is enabled.
     *
     * @param callable $operation
     *
     * @return void
     * @throws CommunicationException
     * @throws TimeOutException
     */
    private function tolerateOutage(callable $operation): void
    {
        try {
            $operation();
        } catch (CommunicationException | TimeOutException $exception) {
            if (!$this->toleratesOutage) {
                throw $exception;
            }

            logger()->channel('stderr')->warning('Meilisearch unreachable; skipped index write: ' . $exception->getMessage());
        }
    }

    /**
     * Get the keys of the models matching the search.
     *
     * @param Builder $builder
     * @return BaseCollection
     */
    public function keys(Builder $builder): BaseCollection
    {
        $scoutKey = $builder->model->getScoutKeyName();

        $searchParams = array_filter([
            'filter' => $this->filters($builder),
            'hitsPerPage' => $builder->limit,
            'sort' => $this->buildSortFromOrderByClauses($builder),
        ]);
        $searchParams['attributesToRetrieve'] = [$scoutKey];

        return $this->mapIdsFrom($this->performSearch($builder, $searchParams), $scoutKey);
    }

    /**
     * Get the filter array for the query.
     *
     * @param Builder $builder
     * @return string
     */
    protected function filters(Builder $builder): string
    {
        $filters = collect($builder->wheres)->map(function ($operation, $key) {
            if (is_array($operation)) {
                [$operator,  $value] = $operation;
            } else {
                $operator = '=';
                $value = $operation;
            }

            if ($operator === 'TO') {
                return sprintf('%s %d TO %d', $key, ...$value);
            }

            if (is_bool($value)) {
                return sprintf('%s%s%s', $key, $operator, $value ? 'true' : 'false');
            }

            return is_numeric($value)
                ? sprintf('%s%s%s', $key, $operator, $value)
                : sprintf('%s%s"%s"', $key, $operator, $value);
        });

        $whereInOperators = [
            'whereIns'    => 'IN',
            'whereNotIns' => 'NOT IN',
        ];

        foreach ($whereInOperators as $property => $operator) {
            if (property_exists($builder, $property)) {
                foreach ($builder->{$property} as $key => $values) {
                    if (in_array($key, ['air_day', 'publication_day', 'air_time_part', 'publication_time_part'], true)) {
                        $expression = str_ends_with($key, '_part')
                            ? ScheduleFilter::dayParts(str_replace('_part', '_minutes', $key), (array) $values)
                            : ScheduleFilter::days($key, (array) $values, $builder->model::searchFilters());

                        if ($expression !== null) {
                            $filters->push(($operator === 'NOT IN' ? 'NOT ' : '') . $expression);
                        }

                        continue;
                    }

                    $filters->push(sprintf('%s %s [%s]', $key, $operator, collect($values)->map(function ($value) {
                        if (is_bool($value)) {
                            return sprintf('%s', $value ? 'true' : 'false');
                        }

                        return filter_var($value, FILTER_VALIDATE_INT) !== false
                            ? sprintf('%s', $value)
                            : sprintf('"%s"', $value);
                    })->values()->implode(', ')));
                }
            }
        }

        if (!empty($builder->options['filter'])) {
            $filters->push('(' . $builder->options['filter'] . ')');
        }

        return $filters->values()->implode(' AND ');
    }
}
