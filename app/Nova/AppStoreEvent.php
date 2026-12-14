<?php

namespace App\Nova;

use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Code;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\MorphTo;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\URL;
use Laravel\Nova\Http\Requests\NovaRequest;
use Stringable;

class AppStoreEvent extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\AppStoreEvent>
     */
    public static string $model = \App\Models\AppStoreEvent::class;

    /**
     * The underlying model resource instance.
     *
     * @var \App\Models\AppStoreEvent|null
     */
    public $resource;

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'reference_name';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'id', 'asc_event_id', 'reference_name',
    ];

    /**
     * The logical group associated with the resource.
     *
     * @var string
     */
    public static $group = 'App Store';

    /**
     * Default ordering by most-recent event.
     *
     * @var array
     */
    public static $orderBy = [
        'publishes_at' => 'desc',
    ];

    /**
     * Determine if the resource should be available for the given request.
     *
     * @param Request $request
     *
     * @return bool
     */
    public static function authorizedToViewAny(Request $request): bool
    {
        return $request->user()?->hasRole('superAdmin') ?? false;
    }

    /**
     * Determine if the current user can create new resources.
     *
     * @param Request $request
     *
     * @return bool
     */
    public static function authorizedToCreate(Request $request): bool
    {
        return false;
    }

    /**
     * Get the fields displayed by the resource.
     *
     * @param NovaRequest $request
     *
     * @return array
     */
    public function fields(NovaRequest $request): array
    {
        return [
            Heading::make('Identification'),

            ID::make()->sortable(),

            Text::make('Reference name', 'reference_name')
                ->readonly()
                ->sortable(),

            URL::make('App Store Connect', fn (): ?string => $this->ascEventUrl())
                ->displayUsing(fn (): ?string => $this->asc_event_id)
                ->exceptOnForms(),

            Badge::make('State')->map([
                'DRAFT' => 'warning',
                'QUEUED' => 'warning',
                'READY_FOR_REVIEW' => 'info',
                'WAITING_FOR_REVIEW' => 'info',
                'IN_REVIEW' => 'info',
                'REJECTED' => 'danger',
                'ACCEPTED' => 'success',
                'APPROVED' => 'success',
                'PUBLISHED' => 'success',
                'PAST' => 'info',
                'ARCHIVED' => 'info',
            ])->sortable(),

            Heading::make('Event'),

            Text::make('Badge')
                ->readonly()
                ->sortable(),

            MorphTo::make('Media', 'model')
                ->types([
                    Anime::class,
                ])
                ->readonly(),

            Text::make('Deep link', 'deep_link')
                ->readonly()
                ->copyable(),

            Code::make('Locales')
                ->json()
                ->onlyOnDetail(),

            Heading::make('Schedule'),

            DateTime::make('Publishes', 'publishes_at')
                ->readonly()
                ->sortable(),

            DateTime::make('Starts', 'starts_at')
                ->readonly()
                ->sortable(),

            DateTime::make('Ends', 'ends_at')
                ->readonly()
                ->sortable(),

            DateTime::make('Submitted', 'submitted_at')
                ->readonly()
                ->hideFromIndex(),

            Heading::make('Meta information'),

            BelongsTo::make('Created by', 'creator', User::class)
                ->nullable()
                ->readonly()
                ->hideFromIndex(),

            DateTime::make('Created at', 'created_at')
                ->readonly()
                ->hideFromIndex(),
        ];
    }

    /**
     * The App Store Connect url of the event.
     *
     * @return string|null
     */
    protected function ascEventUrl(): ?string
    {
        if (empty($this->asc_event_id)) {
            return null;
        }

        return 'https://appstoreconnect.apple.com/apps/' . config('services.apple.connect.app_id') . '/appstore/appevents/' . $this->asc_event_id;
    }

    /**
     * Get the displayable label of the resource.
     *
     * @return Stringable|string
     */
    public static function label(): Stringable|string
    {
        return __('App Store Events');
    }

    /**
     * Get the URI key for the resource.
     *
     * @return string
     */
    public static function uriKey(): string
    {
        return 'app-store-events';
    }

    /**
     * Get the cards available for the resource.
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
        return [];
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
        return [];
    }
}
