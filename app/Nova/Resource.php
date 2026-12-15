<?php

namespace App\Nova;

use Illuminate\Database\Eloquent\Builder;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Resource as NovaResource;

abstract class Resource extends NovaResource
{
    /**
     * Build an "index" query for the given resource.
     *
     * @param NovaRequest $request
     * @param  Builder  $query
     * @return Builder
     */
    public static function indexQuery(NovaRequest $request, $query): Builder
    {
        return $query;
    }

    /**
     * Build a Scout search query for the given resource.
     *
     * @param NovaRequest $request
     * @param  \Laravel\Scout\Builder  $query
     * @return \Laravel\Scout\Builder
     */
    public static function scoutQuery(NovaRequest $request, $query): \Laravel\Scout\Builder
    {
        return $query;
    }

    /**
     * Build a "detail" query for the given resource.
     *
     * @param NovaRequest $request
     * @param  Builder  $query
     * @return Builder
     */
    public static function detailQuery(NovaRequest $request, $query): Builder
    {
        return parent::detailQuery($request, $query);
    }

    /**
     * Build a "relatable" query for the given resource.
     *
     * This query determines which instances of the model may be attached to other resources.
     *
     * @param NovaRequest $request
     * @param  Builder  $query
     * @return Builder
     */
    public static function relatableQuery(NovaRequest $request, $query): Builder
    {
        return parent::relatableQuery($request, $query);
    }

    /**
     * Determine if the current user can attach any models of the given type to the resource.
     *
     * @param NovaRequest $request
     * @param  mixed  $model
     * @param  bool  $invertible
     * @return bool
     */
    public function authorizedToAttachAny(NovaRequest $request, $model, bool $invertible = false): bool
    {
        return $this->authorizedToUpdate($request) && parent::authorizedToAttachAny($request, $model, $invertible);
    }

    /**
     * Determine if the current user can attach the given model to the resource.
     *
     * @param NovaRequest $request
     * @param  mixed  $model
     * @param  bool  $invertible
     * @return bool
     */
    public function authorizedToAttach(NovaRequest $request, $model, bool $invertible = false): bool
    {
        return $this->authorizedToUpdate($request) && parent::authorizedToAttach($request, $model, $invertible);
    }

    /**
     * Determine if the current user can detach the given model from the resource.
     *
     * @param NovaRequest $request
     * @param  mixed  $model
     * @param  string  $relationship
     * @return bool
     */
    public function authorizedToDetach(NovaRequest $request, $model, $relationship): bool
    {
        return $this->authorizedToDelete($request) && parent::authorizedToDetach($request, $model, $relationship);
    }
}
