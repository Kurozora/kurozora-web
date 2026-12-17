<?php

namespace App\Nova;

use App\Enums\Language;
use App\Enums\MediaCollection;
use App\Enums\UserRole as UserRoleEnum;
use App\Models\StaffAction;
use App\Nova\Actions\IssueTimeout;
use App\Nova\Actions\RevokeTimeout;
use App\Nova\Filters\PremiumStatus;
use App\Nova\Filters\UserRole;
use App\Nova\Lenses\UnconfirmedUsers;
use App\Policies\UserAccountPolicy;
use App\Rules\ValidateEmail;
use App\Rules\ValidatePassword;
use DateTimeZone;
use Ebess\AdvancedNovaMediaLibrary\Fields\Images;
use Exception;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Avatar;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\BelongsToMany;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\BooleanGroup;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\MorphMany;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Password;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use Outl1ne\NovaColorField\Color;
use Ramsey\Uuid\Uuid;

class User extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var string
     */
    public static string $model = \App\Models\User::class;

    /**
     * The policy the resource is authorized with.
     *
     * @var string
     */
    public static string $policy = UserAccountPolicy::class;

    /**
     * Determine if the current user can impersonate the given resource.
     *
     * @param  NovaRequest  $request
     * @return bool
     */
    public function authorizedToImpersonate(Request $request): bool
    {
        return $request->user()?->isSuperAdmin() ?? false;
    }

    /**
     * The underlying model resource instance.
     *
     * @var \App\Models\User|null
     */
    public $resource;

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'username';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'id', 'username', 'email',
    ];

    /**
     * Get the fields displayed by the resource.
     *
     * @param Request $request
     *
     * @return array
     * @throws Exception
     */
    public function fields(Request $request): array
    {
        $canSeePrivateFields = function (Request $request) {
            return $request->user()?->can('administer') ?? false;
        };

        return [
            Heading::make('Identification'),

            ID::make()->sortable(),

            BelongsTo::make('Parent', 'parent', User::class)
                ->nullable()
                ->searchable()
                ->canSee($canSeePrivateFields),

            Text::make('UUID', 'uuid')
                ->readonly()
                ->hideFromIndex()
                ->canSee($canSeePrivateFields),

            Text::make('SIWA ID', 'siwa_id')
                ->nullable()
                ->readonly()
                ->hideFromIndex()
                ->canSee($canSeePrivateFields),

            Heading::make('Media'),

            Avatar::make('Profile')
                ->thumbnail(function () {
                    return $this->resource->getFirstMediaFullUrl(MediaCollection::Profile()) ?? asset('images/placeholders/user_profile.webp');
                })->preview(function () {
                    return $this->resource->getFirstMediaFullUrl(MediaCollection::Profile()) ?? asset('images/placeholders/user_profile.webp');
                })
                ->rounded()
                ->deletable(false)
                ->disableDownload()
                ->readonly()
                ->onlyOnPreview(),

            Images::make('Profile')
                ->showStatistics()
                ->setFileName(function ($originalFilename, $extension, $model) {
                    return Uuid::uuid4() . '.' . $extension;
                })
                ->setName(function ($originalFilename, $model) {
                    return $this->resource->username;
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

            Images::make('Banner')
                ->hideFromIndex()
                ->showStatistics()
                ->setFileName(function ($originalFilename, $extension, $model) {
                    return Uuid::uuid4() . '.' . $extension;
                })
                ->setName(function ($originalFilename, $model) {
                    return $this->resource->username;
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

            Text::make('Name', 'username')
                ->sortable()
                ->rules('required', 'max:255'),

            Text::make('Email')
                ->canSee($canSeePrivateFields)
                ->sortable()
                ->rules('required', new ValidateEmail),

            Password::make('Password')
                ->onlyOnForms()
                ->creationRules(['required', new ValidatePassword])
                ->updateRules(['nullable', new ValidatePassword])
                ->canSee($canSeePrivateFields),

            Textarea::make('Biography'),

            Select::make('TV Rating', 'tv_rating')
                ->options([
                    '-1' => __('Allow All Titles'),
                    '1' => __('NR — Not Rated'),
                    '2' => __('G — All Ages'),
                    '3' => __('PG-12 — Parental Guidance Suggested'),
                    '4' => __('R15+ — Violence & Profanity'),
                    '5' => __('R18+ — Adults Only'),
                ])
                ->sortable()
                ->required()
                ->help('The TV rating of the user. For example NR, G, PG-12, etc.')
                ->canSee($canSeePrivateFields),

            Select::make('Timezone')
                ->options(function () {
                    $timestamp = time();
                    $timezone = [];
                    $originalTimezone = date_default_timezone_get();

                    try {
                        foreach (timezone_identifiers_list(DateTimeZone::ALL) as $key => $value) {
                            date_default_timezone_set($value);
                            $timezone[$value] = $value . ' (UTC ' . date('P', $timestamp) . ')';
                        }
                    } finally {
                        date_default_timezone_set($originalTimezone);
                    }

                    return collect($timezone)->sortKeys();
                })
                ->required()
                ->hideFromIndex()
                ->canSee($canSeePrivateFields),

            Select::make('Language', 'language_id')
                ->options(Language::namesByCode())
                ->displayUsingLabels()
                ->nullable()
                ->canSee($canSeePrivateFields),

            Boolean::make('Is Developer')
                ->help('Indicates whether the user is an active Kurozora developer.'),

            Boolean::make('Is Staff')
                ->help('Indicates whether the user is a Kurozora staff.'),

            Boolean::make('Is Early Supporter')
                ->help('Indicates whether the user was one of the early 100 Kurozora users.'),

            Boolean::make('Is Pro')
                ->help('Indicates whether the user has bought Kurozora Pro.')
                ->canSee($canSeePrivateFields),

            Boolean::make('Is Subscribed')
                ->help('Indicates whether the user is subscribed to Kurozora+ services.')
                ->canSee($canSeePrivateFields),

            Boolean::make('Is Verified')
                ->help('Indicates whether the user is verified, because they’re notable in animators, voice actors, entertainment studios, or another designated category.'),

            Date::make('Subscribed At')
                ->hideFromIndex()
                ->help('The date time the user subscribed at.')
                ->canSee($canSeePrivateFields),

            Date::make('Anime Imported At')
                ->hideFromIndex()
                ->help('The date at which the user last imported an anime export file. The cooldown is <strong>' . config('import.cooldown_in_days') . '</strong> day(s).')
                ->canSee($canSeePrivateFields),

            Date::make('Manga Imported At')
                ->hideFromIndex()
                ->help('The date at which the user last imported a manga export file. The cooldown is <strong>' . config('import.cooldown_in_days') . '</strong> day(s).')
                ->canSee($canSeePrivateFields),

            BooleanGroup::make('Roles', 'role_flags')
                ->options([
                    UserRoleEnum::Moderator => 'Moderator',
                    UserRoleEnum::Editor => 'Editor',
                    UserRoleEnum::Admin => 'Admin',
                ])
                ->resolveUsing(function (?UserRoleEnum $roleFlags) {
                    return [
                        UserRoleEnum::Moderator => $roleFlags?->hasFlag(UserRoleEnum::Moderator) ?? false,
                        UserRoleEnum::Editor => $roleFlags?->hasFlag(UserRoleEnum::Editor) ?? false,
                        UserRoleEnum::Admin => $roleFlags?->hasFlag(UserRoleEnum::Admin) ?? false,
                    ];
                })
                ->fillUsing(function (NovaRequest $request, \App\Models\User $user, string $attribute, string $requestAttribute) {
                    if (!$request->exists($requestAttribute)) {
                        return null;
                    }

                    $previousRoleFlags = $user->role_flags?->value ?? UserRoleEnum::None;
                    $grantableRoleFlags = UserRoleEnum::Moderator | UserRoleEnum::Editor | UserRoleEnum::Admin;
                    $selectedRoleFlags = collect(json_decode($request->input($requestAttribute), true))
                        ->filter()
                        ->keys()
                        ->reduce(fn (int $roleFlags, int|string $role) => $roleFlags | (int) $role, 0);

                    $user->role_flags = ($previousRoleFlags & ~$grantableRoleFlags) | ($selectedRoleFlags & $grantableRoleFlags);

                    return function () use ($user, $previousRoleFlags, $request) {
                        StaffAction::recordRoleChanges($user, $previousRoleFlags, $request->user());
                    };
                })
                ->onlyOnForms()
                ->readonly()
                ->help('Roles are managed on the Roles page in the website’s Staff menu.')
                ->canSee(function (Request $request) {
                    return $request->user()?->isSuperAdmin() ?? false;
                }),

            Text::make('Roles', function () {
                return $this->displayRoles();
            })
                ->asHtml()
                ->readonly()
                ->exceptOnForms(),

            HasMany::make('Children', 'children', User::class)
                ->canSee($canSeePrivateFields),

            HasMany::make('Blocked', 'blocked', UserBlock::class),

            MorphMany::make('Notifications'),

            HasMany::make('Favorites', 'favorites', UserFavorite::class),

            BelongsToMany::make('Achievements', 'achievements', Achievement::class)
                ->searchable(),

            HasMany::make('Sessions'),

            HasMany::make('Timeouts', 'timeouts', Timeout::class),
        ];
    }

    /**
     * Get the value that should be displayed to represent the resource.
     *
     * @return string
     */
    public function title(): string
    {
        $user = $this->resource;

        return $user->username . ' (ID: ' . $user->id . ')';
    }

    /**
     * Get the cards available for the request.
     *
     * @param Request $request
     *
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
     *
     * @return array
     */
    public function filters(Request $request): array
    {
        return [
            new UserRole,
            new PremiumStatus()
                ->canSee(function (Request $request) {
                    return $request->user()?->can('administer') ?? false;
                }),
        ];
    }

    /**
     * Get the lenses available for the resource.
     *
     * @param Request $request
     *
     * @return array
     */
    public function lenses(Request $request): array
    {
        return [
            new UnconfirmedUsers()
                ->canSee(function (Request $request) {
                    return $request->user()?->can('administer') ?? false;
                }),
        ];
    }

    /**
     * Get the actions available for the resource.
     *
     * @param Request $request
     *
     * @return array
     */
    public function actions(Request $request): array
    {
        return [
            new IssueTimeout()
                ->canSee(function (Request $request) {
                    return $request->user()?->can('moderate') ?? false;
                })
                ->canRun(function (Request $request) {
                    return $request->user()?->can('moderate') ?? false;
                }),

            new RevokeTimeout()
                ->canSee(function (Request $request) {
                    return $request->user()?->can('moderate') ?? false;
                })
                ->canRun(function (Request $request) {
                    return $request->user()?->can('moderate') ?? false;
                }),
        ];
    }

    /**
     * Renders the user's roles as badges.
     *
     * @return ?string
     */
    private function displayRoles(): ?string
    {
        $user = $this->resource;
        $roles = $user->role_flags?->getFlags() ?? [];

        if (empty($roles)) {
            return null;
        }

        $badges = array_map(fn (UserRoleEnum $role) => $role->description, $roles);
        $warnings = [];

        if ($user->roles_suspended_at !== null) {
            $warnings[] = 'Suspended';
        }

        if (!$user->hasStaffSecondFactor()) {
            $warnings[] = 'No Second Factor';
        }

        $roleString = '';

        foreach ($badges as $badge) {
            $roleString .= '<span class="inline-block align-middle mr-1 pt-1 pr-2 pb-1 pl-2 rounded" style="background-color: #465161; color: #fff;">' . e($badge) . '</span>';
        }

        foreach ($warnings as $warning) {
            $roleString .= '<span class="inline-block align-middle mr-1 pt-1 pr-2 pb-1 pl-2 rounded" style="background-color: #b3261e; color: #fff;">' . e($warning) . '</span>';
        }

        return $roleString;
    }
}
