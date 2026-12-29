<?php

namespace App\Http\Resources;

use App\Enums\MediaCollection;
use App\Enums\RatingStyle;
use App\Models\User;
use App\Services\EmailChangeService;
use App\Services\StaffAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResourceBasic extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var User $resource
     */
    public $resource;

    /**
     * Whether to include private details in the resource.
     *
     * @var bool $shouldIncludeSettings
     */
    private bool $shouldIncludeSettings = false;

    /**
     * Whether to include the details staff see.
     *
     * @var bool $shouldIncludeStaffDetails
     */
    private bool $shouldIncludeStaffDetails = false;

    /**
     * Includes the user's roles, and their email for admins.
     *
     * @return self
     */
    public function includingStaffDetails(): self
    {
        $this->shouldIncludeStaffDetails = true;
        return $this;
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        $profileDecoration = $this->resource->profileDecoration();
        $bannerDecoration = $this->resource->bannerDecoration();
        $resource = UserResourceIdentity::make($this->resource)->toArray($request);
        $resource = array_merge($resource, [
            'uuid' => $this->resource->uuid,
            'attributes' => [
                'slug' => $this->resource->slug,
                'profile' => MediaResource::make(
                    $this->resource->media->where('collection_name', '=', MediaCollection::Profile)
                        ->sortBy('order_column')
                        ->first()
                ),
                'banner' => MediaResource::make(
                    $this->resource->media->where('collection_name', '=', MediaCollection::Banner)
                        ->sortBy('order_column')
                        ->first()
                ),
                'profileDecoration' => $profileDecoration ? ProfileDecorationResource::make($profileDecoration) : null,
                'bannerDecoration' => $bannerDecoration ? ProfileDecorationResource::make($bannerDecoration) : null,
                'username' => $this->resource->username,
                'biography' => $this->resource->biography,
                'biographyHTML' => $this->resource->biography_html,
                'biographyMarkdown' => $this->resource->biography_markdown,
                'followerCount' => $this->resource->followers_count,
                'followingCount' => $this->resource->following_count,
                'ratingsCount' => $this->resource->media_ratings_count,
                'reputationCount' => $this->resource->reputation_count,
                'achievementsCount' => $this->resource->achievements_count,
                'isContributor' => $this->resource->is_contributor,
                'isDeveloper' => $this->resource->is_developer,
                'isEarlySupporter' => $this->resource->is_early_supporter,
                'isStaff' => $this->resource->is_staff,
                'isPro' => $this->resource->is_pro,
                'isSubscribed' => $this->resource->is_subscribed,
                'isVerified' => $this->resource->is_verified,
                'joinedAt' => $this->resource->created_at->timestamp,
                'subscribedAt' => $this->resource->subscribed_at?->timestamp,
            ]
        ]);

        // Only loaded for the details of a profile.
        if ($this->resource->hasHighlights !== null) {
            $resource['attributes']['hasHighlights'] = $this->resource->hasHighlights;
            $resource['attributes']['profileTheme'] = $this->getProfileTheme($request);
        }

        if (auth()->check()) {
            $resource['attributes'] = array_merge($resource['attributes'], $this->getUserSpecificDetails());
        }

        if ($this->shouldIncludeSettings) {
            $resource['attributes'] = array_merge($resource['attributes'], $this->getUserSettings());
        }

        if ($this->shouldIncludeStaffDetails) {
            $resource['attributes']['roleNames'] = app(StaffAccountService::class)->roleNames($this->resource);

            if (auth()->user()?->can('administer')) {
                $resource['attributes']['email'] = $this->resource->email;
                $resource['attributes']['emailConfirmedAt'] = $this->resource->email_verified_at === null ? null : Carbon::parse($this->resource->email_verified_at)->timestamp;
            }
        }

        return $resource;
    }

    /**
     * Returns the user-specific details for the resource.
     *
     * @return array
     */
    protected function getUserSpecificDetails(): array
    {
        $followedUser = $this->resource;
        $user = auth()->user();

        $isFollowed = null;
        $isBlocked = null;
        $isBlockedBy = null;
        $isMuted = null;

        if ($followedUser->id != $user->id) {
            $isFollowed = (bool) $this->resource->isFollowed;
            $isBlocked = $user->loadMissing('blocked')->blocked->contains('blocked_user_id', $followedUser->id);
            $isBlockedBy = $user->loadMissing('blockedBy')->blockedBy->contains('user_id', $followedUser->id);
            $isMuted = $user->hasMuted($followedUser);
        }

        return [
            'isFollowed' => $isFollowed,
            'isBlocked' => $isBlocked,
            'isBlockedBy' => $isBlockedBy,
            'isMuted' => $isMuted,
        ];
    }

    /**
     * Returns the theme other people see on the user's profile.
     *
     * @param Request $request
     *
     * @return array|null
     */
    protected function getProfileTheme(Request $request): ?array
    {
        $settings = $this->resource->settings;
        $profileTheme = $settings?->profileTheme();

        if ($profileTheme === null) {
            return null;
        }

        return [
            ...UserAppThemeResource::make($profileTheme)->toArray($request),
            'id' => $settings->profile_theme,
        ];
    }

    /**
     * Returns the user settings for the resource.
     *
     * @return array
     */
    protected function getUserSettings(): array
    {
        return [
            'preferredLanguage' => $this->resource->language_id,
            'preferredTVRating' => $this->resource->tv_rating,
            'preferredTimezone' => $this->resource->timezone,
            'ratingStyle' => (int) ($this->resource->settings?->rating_style?->value ?? RatingStyle::Standard),
            'emailIsVerified' => $this->resource->hasVerifiedEmail(),
            'pendingEmail' => $this->resource->is(auth()->user()) ? app(EmailChangeService::class)->pendingEmail($this->resource) : null,
            'canChangeUsername' => $this->resource->can_change_username,
            'role' => $this->resource->hasAnyUserRole() ? $this->resource->role_flags->apiRoleID() : null,
            'canContribute' => $this->resource->can('contribute'),
            'canReviewContributions' => $this->resource->can('review-contributions'),
            'canEditCatalog' => $this->resource->can('edit-catalog'),
            'canModerate' => $this->resource->can('moderate'),
            'canAdminister' => $this->resource->can('administer'),
            'canManageRoles' => $this->resource->can('manage-roles'),
            'canManageProviders' => $this->resource->can('manage-providers'),
            'canManageStore' => $this->resource->can('manage-store'),
            'reputationRank' => $this->resource->reputationRank(),
        ];
    }

    /**
     * Enables including user's settings in the resource.
     *
     * @param bool $include
     *
     * @return UserResourceBasic
     */
    function includingSettings(bool $include = true): self
    {
        $this->shouldIncludeSettings = $include;
        return $this;
    }
}
