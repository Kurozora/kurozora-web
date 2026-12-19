<?php

namespace App\View\Components\User;

use App\Enums\UserActivityStatus;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ProfileImage extends Component
{
    /**
     * The user whose profile image is shown.
     *
     * @var User $user
     */
    public User $user;

    /**
     * Whether the image is shown on the user's profile page.
     *
     * @var bool $onProfile
     */
    public bool $onProfile;

    /**
     * The activity status labels keyed by status value.
     *
     * @var array $statusLabels
     */
    public array $statusLabels;

    /**
     * The URL that re-renders the image.
     *
     * @var string $refreshUrl
     */
    public string $refreshUrl;

    /**
     * Create a new component instance.
     *
     * @param User $user
     * @param bool $onProfile
     */
    public function __construct(User $user, bool $onProfile = false)
    {
        $this->user = $user;
        $this->onProfile = $onProfile;
        $this->statusLabels = [
            UserActivityStatus::Online => UserActivityStatus::getDescription(UserActivityStatus::Online),
            UserActivityStatus::SeenRecently => UserActivityStatus::getDescription(UserActivityStatus::SeenRecently),
            UserActivityStatus::Offline => UserActivityStatus::getDescription(UserActivityStatus::Offline),
        ];
        $this->refreshUrl = route('profile.section', [$user, 'profile-image'], false);
    }

    /**
     * Get the view that represents the component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('components.user.profile-image');
    }
}
