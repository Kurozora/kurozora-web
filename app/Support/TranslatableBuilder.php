<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Loads the eager loaded translation of each model in the query of the models.
 */
class TranslatableBuilder extends Builder
{
    /**
     * The name of the relation loaded with the models.
     *
     * @var string
     */
    const string RELATION = 'translation';

    /**
     * The selected column holding the translation.
     *
     * @var string
     */
    const string COLUMN = '__translation';

    /**
     * Whether the last models retrieved carry their translation.
     *
     * @var bool
     */
    private bool $hasLoadedTranslation = false;

    /**
     * Get the hydrated models without eager loading.
     *
     * @param array|string $columns
     *
     * @return array
     */
    public function getModels($columns = ['*']): array
    {
        $relation = $this->translationRelation();
        $this->hasLoadedTranslation = $relation !== null;

        if ($relation === null) {
            return parent::getModels($columns);
        }

        $rows = $this->queryWithTranslation($relation, (array) $columns)->get()->all();
        $translations = [];

        foreach ($rows as $index => $row) {
            $translations[$index] = $row->{self::COLUMN};
            unset($row->{self::COLUMN});
        }

        $models = $this->model->hydrate($rows)->all();
        $relatedModel = $relation->getRelated();

        foreach ($models as $index => $model) {
            $translation = $translations[$index];
            $model->setRelation(self::RELATION, $translation === null
                ? null
                : $relatedModel->newFromBuilder(json_decode($translation, true, flags: JSON_THROW_ON_ERROR)));
        }

        return $models;
    }

    /**
     * Eagerly load the relationship on a set of models.
     *
     * @param array   $models
     * @param string  $name
     * @param Closure $constraints
     *
     * @return array
     */
    protected function eagerLoadRelation(array $models, $name, Closure $constraints): array
    {
        if ($name === self::RELATION && $this->hasLoadedTranslation) {
            return $models;
        }

        return parent::eagerLoadRelation($models, $name, $constraints);
    }

    /**
     * The translation relation when the query can carry it.
     *
     * @return HasOne|null
     */
    private function translationRelation(): ?HasOne
    {
        $constraints = $this->eagerLoad[self::RELATION] ?? null;

        if ($constraints === null
            || $this->query->from !== $this->model->getTable()
            || !empty($this->query->groups)
            || !empty($this->query->unions)
            || $this->query->distinct) {
            return null;
        }

        $relation = $this->getRelation(self::RELATION);
        $constraints($relation);

        return empty($relation->getQuery()->getEagerLoads()) ? $relation : null;
    }

    /**
     * The query of the models with their translation selected.
     *
     * @param HasOne $relation
     * @param array  $columns
     *
     * @return QueryBuilder
     */
    private function queryWithTranslation(HasOne $relation, array $columns): QueryBuilder
    {
        $relatedModel = $relation->getRelated();
        $grammar = $this->query->getGrammar();
        $pairs = collect([
            $relatedModel->getKeyName(),
            $relation->getForeignKeyName(),
            $this->model->getLocaleKey(),
            ...$this->model->translatedAttributes,
        ])
            ->map(fn (string $column) => "'" . $column . "', " . $grammar->wrap($relatedModel->qualifyColumn($column)))
            ->merge(collect([$relatedModel->getCreatedAtColumn(), $relatedModel->getUpdatedAtColumn(), $relatedModel->getDeletedAtColumn()])
                ->map(fn (string $column) => "'" . $column . "', cast(" . $grammar->wrap($relatedModel->qualifyColumn($column)) . ' as char)'))
            ->implode(', ');

        $translation = $relation->getQuery()
            ->toBase()
            ->selectRaw('json_object(' . $pairs . ')')
            ->whereColumn($relation->getQualifiedForeignKeyName(), '=', $relation->getQualifiedParentKeyName())
            ->limit(1);

        $query = clone $this->query;

        if ($query->columns === null) {
            $query->select($columns);
        }

        return $query->selectSub($translation, self::COLUMN);
    }
}
