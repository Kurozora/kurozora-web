<?php

namespace App\Nova;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Http\Requests\NovaRequest;
use Validator;

class Casting extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var string
     */
    public static string $model = \App\Models\Casting::class;

    /**
     * The underlying model resource instance.
     *
     * @var \App\Models\Casting|null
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
        'id', 'character.id', 'character.slug', 'person.id', 'person.first_name', 'person.last_name'
    ];

    /**
     * The relationships that should be eager loaded on index queries.
     *
     * @var array
     */
    public static $with = [
        'character.translations',
        'person',
        'language',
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

            BelongsTo::make('Character')
                ->searchable()
                ->sortable()
                ->required(),

            BelongsTo::make('Person')
                ->searchable()
                ->sortable()
                ->nullable()
                ->help('The voice actor. Leave empty for manga, or when unknown.'),

            BelongsTo::make('Language')
                ->sortable()
                ->nullable()
                ->help('Usually Japanese or English. Leave empty for manga, or when unknown.'),

            HasMany::make('Cast', 'mediaCasts', MediaCast::class),
        ];
    }

    /**
     * Get the value that should be displayed to represent the resource.
     *
     * @return string
     */
    public function title(): string
    {
        $casting = $this->resource;

        $details = collect([
            $casting->person?->full_name,
            $casting->language?->name,
            'ID: ' . $casting->id,
        ])->filter()->implode(', ');

        return ($casting->character?->name ?? 'Unknown') . ' (' . $details . ')';
    }

    /**
     * Determine if this resource is available for navigation.
     *
     * @param Request $request
     * @return bool
     */
    public static function availableForNavigation(Request $request): bool
    {
        return $request->user()->can('viewCasting');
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
        $character = $request->post('character');
        $person = $request->post('person');
        $language = $request->post('language');

        $unique = Rule::unique(\App\Models\Casting::TABLE_NAME, 'character_id')->where(function ($query) use ($resourceID, $character, $person, $language) {
            if ($resourceID) {
                $query->whereNotIn('id', [$resourceID]);
            }

            return $query->where([
                ['character_id', $character],
                ['person_id', $person],
                ['language_id', $language],
            ]);
        });

        $uniqueValidator = Validator::make($request->only('character'), [
            'character' => [$unique],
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
