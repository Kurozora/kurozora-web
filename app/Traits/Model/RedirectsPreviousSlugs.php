<?php

namespace App\Traits\Model;

use App\Models\PreviousSlug;
use Illuminate\Database\Eloquent\Model;

trait RedirectsPreviousSlugs
{
    /**
     * Retrieve the model for a bound value, or redirect an old slug to the current one.
     *
     * @param mixed       $value
     * @param string|null $field
     *
     * @return Model|null
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        return parent::resolveRouteBinding($value, $field) ?? $this->redirectPreviousSlug($value, $field, false);
    }

    /**
     * Retrieve the model including deleted ones, or redirect an old slug to the current one.
     *
     * @param mixed       $value
     * @param string|null $field
     *
     * @return Model|null
     */
    public function resolveSoftDeletableRouteBinding($value, $field = null): ?Model
    {
        return parent::resolveSoftDeletableRouteBinding($value, $field) ?? $this->redirectPreviousSlug($value, $field, true);
    }

    /**
     * Redirect a request for an old slug to the model's current slug.
     *
     * @param mixed       $value
     * @param string|null $field
     * @param bool        $isDeletedIncluded
     *
     * @return null
     */
    private function redirectPreviousSlug(mixed $value, ?string $field, bool $isDeletedIncluded): null
    {
        if (($field ?? $this->getRouteKeyName()) !== 'slug') {
            return null;
        }

        $previousSlug = PreviousSlug::where('model_type', '=', $this->getMorphClass())
            ->where('slug', '=', $value)
            ->first();
        $query = $isDeletedIncluded ? $this->newQuery()->withTrashed() : $this->newQuery();
        $model = $previousSlug === null ? null : $this->resolveRouteBindingQuery($query, $previousSlug->model_id, $this->getKeyName())->first();

        if ($model === null) {
            return null;
        }

        $segments = request()->segments();
        $index = array_search($value, $segments, true);

        if ($index !== false) {
            $segments[$index] = $model->slug;
        }

        $target = '/' . implode('/', $segments);

        if ($queryString = request()->getQueryString()) {
            $target .= '?' . $queryString;
        }

        abort(redirect($target, 301));
    }
}
