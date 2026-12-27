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

class Post extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Post>
     */
    public static string $model = \App\Models\Post::class;

    /**
     * The policy the resource is authorized with.
     *
     * @var string
     */
    public static string $policy = ModerationPolicy::class;

    /**
     * The underlying model resource instance.
     *
     * @var \App\Models\Post|null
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
        'hashtaggables',
        'linkPreview',
        'mentionModels',
        'parentPost',
        'replies',
        'reposts',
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

            BelongsTo::make('Parent Post', 'parentPost', Post::class)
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
                ->help('Check the box if the post is <b>Not Safe For Work</b>.'),

            Boolean::make('Is Pinned')
                ->default(false)
                ->required()
                ->sortable()
                ->help('Check the box if the post is pinned to the user’s profile.'),

            Boolean::make('Is Reply')
                ->default(false)
                ->required()
                ->sortable()
                ->help('Check the box if the post is a reply to another post.'),

            Boolean::make('Is Repost')
                ->default(false)
                ->required()
                ->sortable()
                ->help('Check the box if the post is a repost of another post.'),

            Boolean::make('Is Spoiler')
                ->default(false)
                ->required()
                ->sortable()
                ->help('Check the box if the post contains spoilers.'),

            HasMany::make('Replies', 'replies', Post::class),

            HasMany::make('Reposts', 'reposts', Post::class),

            HasOne::make('Link Preview'),

            MorphMany::make('Mentions', 'mentionModels', Mention::class),

            HasMany::make('Hashtags', 'hashtaggables', Hashtaggable::class)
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
        $post = $this->resource;
        $postContent = str($post->content)
            ->limit(20)
            ->toString();

        if (!is_string($postContent) || !strlen($postContent)) {
            $postContent = 'No post content';
        }

        return $postContent . ' (ID: ' . $post->id . ')';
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
