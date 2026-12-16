<?php

namespace App\Nova;

use App\Enums\Country;
use App\Enums\DayOfWeek;
use App\Enums\MediaCollection;
use App\Enums\SeasonOfYear;
use App\Enums\Source;
use App\Enums\Status;
use App\Enums\TitleType;
use App\Enums\TvRating;
use App\Nova\Actions\ScrapeGame;
use App\Nova\Actions\ScrapeNewGame;
use App\Nova\Filters\IsNsfw;
use App\Nova\Filters\StartedAtYear;
use Ebess\AdvancedNovaMediaLibrary\Fields\Images;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Kiritokatklian\NovaAstrotranslatable\HandlesTranslatable;
use Laravel\Nova\Fields\Avatar;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Code;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\MorphMany;
use Laravel\Nova\Fields\MorphOne;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use Outl1ne\NovaColorField\Color;
use Ramsey\Uuid\Uuid;

class Game extends Resource
{
    use HandlesTranslatable;

    /**
     * The model the resource corresponds to.
     *
     * @var string
     */
    public static string $model = \App\Models\Game::class;

    /**
     * The underlying model resource instance.
     *
     * @var \App\Models\Game|null
     */
    public $resource;

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'title';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'id', 'slug', 'original_title'
    ];

    /**
     * The relationships that should be eager loaded on index queries.
     *
     * @var array
     */
    public static $with = [
        'media',
        'translation'
    ];

    /**
     * Get the fields displayed by the resource.
     *
     * @param NovaRequest $request
     *
     * @return array
     * @throws Exception
     */
    public function fields(NovaRequest $request): array
    {
        return Anime::withContributableFieldsReadOnly([
            Heading::make('Identification'),

            ID::make()->sortable(),

            BelongsTo::make('Parent', 'parent', Game::class)
                ->searchable()
                ->nullable()
                ->help('The ID of the parent game. Usually exists when the game is a Mod or a DLC of another game.'),

            Number::make('IGDB ID')
                ->hideFromIndex()
                ->help('Used to identify the Game on <a target="_blank" href="https://igdb.com/games/' . ($this->resource->igdb_id ?? 'slug-identifier') . '">IGDB</a>'),

            Text::make('IGDB Slug')
                ->hideFromIndex()
                ->help('Used to identify the Game on <a target="_blank" href="https://igdb.com/games/' . ($this->resource->igdb_slug ?? 'slug-identifier') . '">IGDB</a>'),

            Heading::make('Media'),

            Avatar::make('Poster')
                ->thumbnail(function () {
                    return $this->resource->getFirstMediaFullUrl(MediaCollection::Poster());
                })->preview(function () {
                    return $this->resource->getFirstMediaFullUrl(MediaCollection::Poster());
                })
                ->squared()
                ->deletable(false)
                ->disableDownload()
                ->readonly()
                ->onlyOnPreview(),

            Images::make('Poster', MediaCollection::Poster)
                ->showStatistics()
                ->setFileName(function ($originalFilename, $extension, $model) {
                    return Uuid::uuid4() . '.' . $extension;
                })
                ->setName(function ($originalFilename, $model) {
                    return $this->resource->original_title;
                })
                ->customPropertiesFields([
                    Heading::make('Colors (automatically generated if empty)'),

                    Color::make('Background Color')
                        ->slider()
                        ->help('The average background color of the image.'),

                    Color::make('Text Color 1')
                        ->slider()
                        ->help('The primary text color that may be used if the background color is displayed.'),

                    Color::make('Text Color 2')
                        ->slider()
                        ->help('The secondary text color that may be used if the background color is displayed.'),

                    Color::make('Text Color 3')
                        ->slider()
                        ->help('The tertiary text color that may be used if the background color is displayed.'),

                    Color::make('Text Color 4')
                        ->slider()
                        ->help('The final post-tertiary text color that may be used if the background color is displayed.'),

                    Heading::make('Dimensions (automatically generated if empty)'),

                    Number::make('Width')
                        ->help('The maximum width available for the image.'),

                    Number::make('Height')
                        ->help('The maximum height available for the image.'),
                ]),

            Images::make('Banner', MediaCollection::Banner)
                ->hideFromIndex()
                ->showStatistics()
                ->setFileName(function ($originalFilename, $extension, $model) {
                    return Uuid::uuid4() . '.' . $extension;
                })
                ->setName(function ($originalFilename, $model) {
                    return $this->resource->original_title;
                })
                ->customPropertiesFields([
                    Heading::make('Colors (automatically generated if empty)'),

                    Color::make('Background Color')
                        ->slider()
                        ->help('The average background color of the image.'),

                    Color::make('Text Color 1')
                        ->slider()
                        ->help('The primary text color that may be used if the background color is displayed.'),

                    Color::make('Text Color 2')
                        ->slider()
                        ->help('The secondary text color that may be used if the background color is displayed.'),

                    Color::make('Text Color 3')
                        ->slider()
                        ->help('The tertiary text color that may be used if the background color is displayed.'),

                    Color::make('Text Color 4')
                        ->slider()
                        ->help('The final post-tertiary text color that may be used if the background color is displayed.'),

                    Heading::make('Dimensions (automatically generated if empty)'),

                    Number::make('Width')
                        ->help('The maximum width available for the image.'),

                    Number::make('Height')
                        ->help('The maximum height available for the image.'),
                ]),

            Heading::make('Meta information'),

            Text::make('Slug')
                ->onlyOnForms()
                ->help('Used to identify the Game in a URL: ' . config('app.url') . '/games/<strong>' . ($this->resource->slug ?? 'slug-identifier') . '</strong>. Leave empty to auto-generate from title.'),

            Text::make('Title', 'original_title')
                ->sortable()
                ->required(),

            Code::make('Synonym Titles')
                ->json()
                ->sortable()
                ->help('Other names the game is known by globally.')
                ->rules(['json'])
                ->nullable(),

            Text::make('Title Translations', 'title')
                ->hideFromIndex()
                ->required()
                ->translatable(),

            Textarea::make('Synopsis Translations', 'synopsis')
                ->nullable()
                ->translatable()
                ->help('A short description of the Game.'),

            Text::make('Tagline Translations', 'tagline')
                ->hideFromIndex()
                ->nullable()
                ->translatable(),

            Select::make('Source', 'source_id')
                ->options(Source::names())
                ->displayUsingLabels()
                ->sortable()
                ->required()
                ->help('The adaptation source of the game. For example Light Novel, Game, Original, etc. If no source is available, especially for older anime, then choose Unknown.'),

            Select::make('Media Type', 'media_type_id')
                ->options(TitleType::names('game'))
                ->displayUsingLabels()
                ->sortable()
                ->required()
                ->help('The general type of the game. For example DLC, Mod, etc.'),

            Select::make('TV rating', 'tv_rating_id')
                ->options(TvRating::names())
                ->displayUsingLabels()
                ->sortable()
                ->required()
                ->help('The TV rating of the game. For example NR, G, PG-12, etc.'),

            Select::make('Country of Origin', 'country_id')
                ->options(Country::names())
                ->displayUsingLabels()
                ->searchable()
                ->sortable()
                ->required()
                ->help('The country the game originated from. For example Japan, Korea, China and the US.'),

            Select::make('Status', 'status_id')
                ->options(Status::names('game'))
                ->displayUsingLabels()
                ->sortable()
                ->required()
                ->help('The publication status of the game such as.'),

            Boolean::make('Is NSFW')
                ->sortable()
                ->help('NSFW: Not Safe For Work (not suitable for watchers under the age of 18).'),

            Heading::make('Aggregates'),

            Number::make('Edition Count')
                ->help('The total number of editions.'),

            Heading::make('Schedule'),

            Date::make('Published at')
                ->displayUsing(function ($publishedAt) {
                    return $publishedAt?->format('Y-m-d');
                })
                ->hideFromIndex()
                ->help('The date on which the game first published. For example: 2015-12-03'),

            Number::make('Duration')
                ->onlyOnForms()
                ->required()
                ->help('The average play-time in <b>seconds</b>.'),

            Select::make('Publication day')
                ->options(DayOfWeek::asSelectArray())
                ->displayUsing(function (?DayOfWeek $dayOfWeek) {
                    return $dayOfWeek?->key;
                })
                ->hideFromIndex()
                ->help('The day of the week the game publishes at. For example: Thursday'),

            Select::make('Publication season')
                ->options(SeasonOfYear::asSelectArray())
                ->displayUsing(function (?SeasonOfYear $seasonOfYear) {
                    return $seasonOfYear?->key;
                })
                ->help('The season of the year the game publishes in.<br />Jan-Mar: Winter<br />Apr-Jun: Spring<br />Jul-Sep: Summer<br />Oct-Dec: Fall'),

            Heading::make('Legal'),

            Textarea::make('Copyright')
                ->hideFromIndex()
                ->help('For example: © ' . date('Y') . ' Kurozora'),

            HasMany::make('Translations', 'translations', GameTranslation::class),

            MorphMany::make('Videos'),

            MorphMany::make('Genres', 'mediaGenres', MediaGenre::class),

            MorphMany::make('Themes', 'mediaThemes', MediaTheme::class),

            MorphMany::make('Tags', 'mediaTags', MediaTag::class),

            MorphMany::make('Franchises', 'mediaFranchises', MediaFranchise::class),

            MorphMany::make('Languages', 'mediaLanguages', MediaLanguage::class),

            MorphMany::make('Cast', 'mediaCasts', MediaCast::class),

            MorphMany::make('Relations', 'mediaRelations', MediaRelation::class),

            MorphMany::make('Staff', 'mediaStaff', MediaStaff::class),

            MorphMany::make('Studios', 'mediaStudios', MediaStudio::class),

            MorphOne::make('Stats', 'mediaStat', MediaStat::class),
        ], \App\Models\Game::class, ['source_id', 'media_type_id', 'tv_rating_id', 'country_id', 'status_id', 'parent']);
    }

    /**
     * Get the value that should be displayed to represent the resource.
     *
     * @return string
     */
    public function title(): string
    {
        $game = $this->resource;

        return $game->original_title . ' (ID: ' . $game->id . ')';
    }

    /**
     * Returns the user-friendly display name of the resource.
     *
     * @return string
     */
    public static function label(): string
    {
        return 'Game';
    }

    /**
     * Get the cards available for the request.
     *
     * @param NovaRequest $request
     *
     * @return array
     */
    public function cards(NovaRequest $request): array
    {
        return [];
    }

    /**
     * Get the filters available for the resource.
     *
     * @param NovaRequest $request
     *
     * @return array
     */
    public function filters(NovaRequest $request): array
    {
        return [
            new Filters\SeasonOfYear,
            new StartedAtYear,
            new IsNsfw
        ];
    }

    /**
     * Get the lenses available for the resource.
     *
     * @param NovaRequest $request
     *
     * @return array
     */
    public function lenses(NovaRequest $request): array
    {
        return [];
    }

    /**
     * Get the actions available for the resource.
     *
     * @param NovaRequest $request
     *
     * @return array
     */
    public function actions(NovaRequest $request): array
    {
        return [
            ScrapeNewGame::make()
                ->canSee(function ($request) {
                    return $request->user()->can('edit-catalog');
                })
                ->confirmButtonText('Scrape New Game')
                ->standalone(),
            ScrapeGame::make()
                ->confirmText('Are you sure you want to scrape this game?')
                ->confirmButtonText('Scrape Game')
                ->canSee(function ($request) {
                    return $request->user()->can('edit-catalog');
                })->showInline(),
        ];
    }

    /**
     * Build a "relatable" query for media types.
     *
     * @param NovaRequest $request
     * @param Builder     $query
     *
     * @return Builder
     */
    public static function relatableMediaTypes(NovaRequest $request, Builder $query): Builder
    {
        return $query->where('type', 'game');
    }

    /**
     * Build a "relatable" query for statuses.
     *
     * @param NovaRequest $request
     * @param Builder     $query
     *
     * @return Builder
     */
    public static function relatableStatuses(NovaRequest $request, Builder $query): Builder
    {
        return $query->where('type', 'game');
    }
}
