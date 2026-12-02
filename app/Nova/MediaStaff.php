<?php

namespace App\Nova;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\MorphTo;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Nova;
use Laravel\Nova\Query\Search\SearchableMorphToRelation;
use Validator;

class MediaStaff extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var string
     */
    public static string $model = \App\Models\MediaStaff::class;

    /**
     * The underlying model resource instance.
     *
     * @var \App\Models\MediaStaff|null
     */
    public $resource;

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'id';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'id', 'person.id', 'person.first_name', 'person.last_name', 'person.family_name', 'person.given_name', 'model.id'
    ];

    /**
     * Get the searchable columns for the resource.
     *
     * @return array
     */
    public static function searchableColumns(): array
    {
        return [
            ...static::$search,
            new SearchableMorphToRelation('model', 'original_title', [Anime::class, Game::class, Manga::class]),
        ];
    }

    /**
     * Get the fields displayed by the resource.
     *
     * @param Request $request
     * @return array
     */
    public function fields(Request $request): array
    {
        return [
            Heading::make('Identification')
                ->onlyOnDetail(),

            ID::make()->sortable(),

            Heading::make('Meta information'),

            MorphTo::make('Model')
                ->types([
                    Anime::class,
                    Episode::class,
                    Game::class,
                    Manga::class,
                ])
                ->searchable()
                ->required(),

            BelongsTo::make('Person')
                ->searchable()
                ->sortable()
                ->required(),

            BelongsTo::make('Staff Role')
                ->searchable()
                ->sortable(),
        ];
    }

    /**
     * Determine if this resource is available for navigation.
     *
     * @param Request $request
     * @return bool
     */
    public static function availableForNavigation(Request $request): bool
    {
        return $request->user()->can('viewMediaStaff');
    }

    /**
     * Handle any post-validation processing.
     *
     * @param NovaRequest $request
     * @param \Illuminate\Validation\Validator $validator
     * @return void
     * @throws ValidationException
     */
    protected static function afterValidation(NovaRequest $request, $validator): void
    {
        $resourceID = $request->resourceId;
        $modelType = Nova::modelInstanceForKey($request->post('model_type'))?->getMorphClass();
        $modelID = $request->post('model');
        $person = $request->post('person');
        $staffRole = $request->post('staffRole');

        $unique = Rule::unique(\App\Models\MediaStaff::TABLE_NAME, 'staff_role_id')->where(function ($query) use($modelType, $resourceID, $modelID, $person, $staffRole) {
            if ($resourceID) {
                $query->whereNotIn('id', [$resourceID]);
            }

            return $query
                ->where([
                    ['model_type', $modelType],
                    ['model_id', $modelID],
                    ['person_id', $person],
                    ['staff_role_id', $staffRole]
                ]);
        });

        $uniqueValidator = Validator::make($request->only('staffRole'), [
            'staffRole' => [$unique],
        ], [
            'staffRole' => __('validation.unique')
        ]);

        $uniqueValidator->validate();
    }

    /**
     * Get the cards available for the request.
     *
     * @param Request $request
     * @return array
     */
    public function cards(Request $request): array
    {
        return [];
    }

    /**
     * Get the filters available for the resource.
     *
     * @param Request $request
     * @return array
     */
    public function filters(Request $request): array
    {
        return [];
    }

    /**
     * Get the lenses available for the resource.
     *
     * @param Request $request
     * @return array
     */
    public function lenses(Request $request): array
    {
        return [];
    }

    /**
     * Get the actions available for the resource.
     *
     * @param Request $request
     * @return array
     */
    public function actions(Request $request): array
    {
        return [];
    }
}
