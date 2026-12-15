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
        $model = parent::resolveRouteBinding($value, $field);

        if ($model !== null || ($field ?? $this->getRouteKeyName()) !== 'slug') {
            return $model;
        }

        $previousSlug = PreviousSlug::where('model_type', '=', $this->getMorphClass())
            ->where('slug', '=', $value)
            ->first();
        $model = $previousSlug === null ? null : $this->resolveRouteBindingQuery($this->newQuery(), $previousSlug->model_id, $this->getKeyName())->first();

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
