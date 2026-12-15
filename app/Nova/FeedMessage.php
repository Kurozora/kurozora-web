<?php

namespace App\Nova;

use App\Policies\ModerationPolicy;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Card;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Code;
use Laravel\Nova\Fields\Field;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\HasOne;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\MorphMany;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Lenses\Lens;

class FeedMessage extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\FeedMessage>
     */
    public static string $model = \App\Models\FeedMessage::class;

    /**
     * The policy the resource is authorized with.
     *
     * @var string
     */
    public static string $policy = ModerationPolicy::class;

    /**
     * The underlying model resource instance.
     *
     * @var \App\Models\FeedMessage|null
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
        'id',
    ];

    /**
     * The relationships that should be eager loaded on index queries.
     *
     * @var array
     */
    public static $with = [
        'feedMessageHashtags',
        'linkPreview',
        'mentionModels',
        'parentMessage',
        'replies',
        'reShares',
        'user'
    ];

    /**
     * Get the fields displayed by the resource.
     *
     * @return array<int, Field>
     */
    public function fields(NovaRequest $request): array
    {
        return [
            Heading::make('Identification')
                ->onlyOnDetail(),

            ID::make()->sortable(),

            BelongsTo::make('User', 'user', User::class)
                ->sortable()
                ->searchable(),

            BelongsTo::make('Parent Feed Message', 'parentMessage', FeedMessage::class)
                ->sortable()
                ->searchable(),

            Heading::make('Meta information'),

            Text::make('Content'),

            Code::make('Content HTML')
                ->onlyOnDetail(),

            Code::make('Content Markdown')
                ->onlyOnDetail(),

            Text::make('Last Link')
                ->onlyOnDetail(),

            Boolean::make('Is NSFW')
                ->default(false)
                ->required()
                ->sortable()
                ->help('Check the box if the message is <b>Not Safe For Work</b>.'),

            Boolean::make('Is Pinned')
                ->default(false)
                ->required()
                ->sortable()
                ->help('Check the box if the message is pinned to the user’s profile.'),

            Boolean::make('Is Reply')
                ->default(false)
                ->required()
                ->sortable()
                ->help('Check the box if the message is a reply to another message.'),

            Boolean::make('Is Reshare')
                ->default(false)
                ->required()
                ->sortable()
                ->help('Check the box if the message is a reshare of another message.'),

            Boolean::make('Is Spoiler')
                ->default(false)
                ->required()
                ->sortable()
                ->help('Check the box if the message contains spoilers.'),

            HasMany::make('Replies', 'replies', FeedMessage::class),

            HasMany::make('Re-shares', 'reShares', FeedMessage::class),

            HasOne::make('Link Preview'),

            MorphMany::make('Mentions', 'mentionModels', Mention::class),

            HasMany::make('Feed Message Hashtags')
                ->onlyOnDetail(),
        ];
    }

    /**
     * Get the value that should be displayed to represent the resource.
     *
     * @return string
     */
    public function title(): string
    {
        $feedMessage = $this->resource;
        $feedMessageContent = str($feedMessage->content)
            ->limit(20)
            ->toString();

        if (!is_string($feedMessageContent) || !strlen($feedMessageContent)) {
            $feedMessageContent = 'No feed message content';
        }

        return $feedMessageContent . ' (ID: ' . $feedMessage->id . ')';
    }

    /**
     * Get the cards available for the resource.
     *
     * @return array<int, Card>
     */
    public function cards(NovaRequest $request): array
    {
        return [];
    }

    /**
     * Get the filters available for the resource.
     *
     * @return array<int, Filter>
     */
    public function filters(NovaRequest $request): array
    {
        return [];
    }

    /**
     * Get the lenses available for the resource.
     *
     * @return array<int, Lens>
     */
    public function lenses(NovaRequest $request): array
    {
        return [];
    }

    /**
     * Get the actions available for the resource.
     *
     * @return array<int, Action>
     */
    public function actions(NovaRequest $request): array
    {
        return [];
    }
}
