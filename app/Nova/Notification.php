<?php

namespace App\Nova;

use App\Policies\OwnerOnlyPolicy;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Code;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\MorphTo;
use Laravel\Nova\Fields\Text;

class Notification extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var string
     */
    public static $model = \App\Models\Notification::class;

    /**
     * The underlying model resource instance.
     *
     * @var \App\Models\Notification|null
     */
    public $resource;

    /**
     * The policy the resource is authorized with.
     *
     * @var string
     */
    public static string $policy = OwnerOnlyPolicy::class;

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
        'id', 'type'
    ];

    /**
     * Get the fields displayed by the resource.
     *
     * @param Request $request
     * @return array
     */
    public function fields(Request $request): array
    {
        $notification = $this->resource;

        return [
            Heading::make('Identification'),

            Text::make('UUID', 'id')
                ->required()
                ->hideFromIndex(),

            Heading::make('Meta information'),

            Text::make('Type')
                ->required()
                ->sortable(),

            Text::make('Body', function() use ($notification) { return $notification->description; })
                ->readonly(),

            MorphTo::make('Receiver', 'notifiable')->types([
                User::class
            ])->searchable(),

            Boolean::make('Is read', function() { return $this->resource->read_at != null; })
                ->readonly()
                ->onlyOnIndex(),

            Code::make('Extra data', 'data')
                ->json()
                ->hideFromIndex(),

            DateTime::make('Read at')
                ->hideFromIndex(),

            DateTime::make('Created at')
                ->hideFromIndex(),

            DateTime::make('Updated at')
                ->hideFromIndex(),
        ];
    }
}
