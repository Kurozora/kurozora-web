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

class MediaCast extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var string
     */
    public static string $model = \App\Models\MediaCast::class;

    /**
     * The underlying model resource instance.
     *
     * @var \App\Models\MediaCast|null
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
        'id', 'model.id'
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
     * The relationships that should be eager loaded on index queries.
     *
     * @var array
     */
    public static $with = [
        'model.translations',
        'casting.character.translations',
        'casting.person',
        'casting.language',
    ];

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

            BelongsTo::make('Casting')
                ->searchable()
                ->required()
                ->help('The character, voice actor and language. Create the casting first if it doesn’t exist yet.'),

            BelongsTo::make('Cast Role')
                ->sortable()
                ->help('If you’re not sure what role the character has, choose "Supporting Character".'),
        ];
    }

    /**
     * Get the value that should be displayed to represent the resource.
     *
     * @return string
     */
    public function title(): string
    {
        $mediaCast = $this->resource;

        $modelTitle = $mediaCast->model?->title ?? 'Unknown';
        $characterName = $mediaCast->casting?->character?->name ?? 'Unknown';
        $personName = $mediaCast->casting?->person?->full_name ?? 'Unknown';

        return $personName . ' as ' . $characterName . ' in ' . $modelTitle . ' (ID: ' . $mediaCast->id . ')';
    }

    /**
     * Determine if this resource is available for navigation.
     *
     * @param Request $request
     * @return bool
     */
    public static function availableForNavigation(Request $request): bool
    {
        return $request->user()->can('viewMediaCast');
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
        $casting = $request->post('casting');
        $castRole = $request->post('castRole');

        $unique = Rule::unique(\App\Models\MediaCast::TABLE_NAME, 'cast_role_id')->where(function ($query) use ($resourceID, $modelType, $modelID, $casting, $castRole) {
            if ($resourceID) {
                $query->whereNotIn('id', [$resourceID]);
            }

            return $query->where([
                ['model_type', $modelType],
                ['model_id', $modelID],
                ['casting_id', $casting],
                ['cast_role_id', $castRole],
            ]);
        });

        $uniqueValidator = Validator::make($request->only('castRole'), [
            'castRole' => [$unique],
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
