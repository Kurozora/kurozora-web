<?php

namespace App\Livewire\Profile;

use App\Contracts\UpdatesUserProfileInformation;
use App\Enums\MediaCollection;
use App\Enums\ProfileDecorationKind;
use App\Models\User;
use App\Support\ProfileDecorations;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;

class UpdateProfileInformationForm extends Component
{
    use WithFileUploads;

    /**
     * The component's state.
     *
     * @var array
     */
    public array $state = [];

    /**
     * The new profile image for the user.
     *
     * @var mixed
     */
    public mixed $profileImage = null;

    /**
     * The new banner image for the user.
     *
     * @var mixed
     */
    public mixed $bannerImage = null;

    /**
     * Whether saving removes the user's profile image.
     *
     * @var bool
     */
    public bool $removesProfileImage = false;

    /**
     * Whether saving removes the user's banner image.
     *
     * @var bool
     */
    public bool $removesBannerImage = false;

    /**
     * The component's listeners.
     *
     * @var array
     */
    protected $listeners = [
        'refresh-component' => '$refresh'
    ];

    /**
     * Prepare the component.
     *
     * @return void
     */
    public function mount(): void
    {
        $user = auth()->user();

        $this->state = [
            'nickname' => $user->username,
            'biography' => $user->biography,
            'profileDecoration' => $user->profileDecoration()?->slug,
            'bannerDecoration' => $user->bannerDecoration()?->slug,
        ];
    }

    /**
     * Get the current user of the application.
     *
     * @return User|null
     */
    public function getUserProperty(): User|null
    {
        return auth()->user()
            ->load(['media', 'settings']);
    }

    /**
     * Update the user's profile information.
     *
     * @param UpdatesUserProfileInformation $updater
     * @return void
     */
    public function updateProfileInformation(UpdatesUserProfileInformation $updater): void
    {
        $this->resetErrorBag();

        $attributes = $this->state;

        if (!empty($this->profileImage)) {
            $attributes = array_merge($attributes, ['profileImage' => $this->profileImage]);
        }

        if (!empty($this->bannerImage)) {
            $attributes = array_merge($attributes, ['bannerImage' => $this->bannerImage]);
        }

        $user = auth()->user();
        $updater->update($user, $attributes);

        if ($this->removesProfileImage && empty($this->profileImage)) {
            $user->clearMediaCollection(MediaCollection::Profile);
        }

        if ($this->removesBannerImage && empty($this->bannerImage)) {
            $user->clearMediaCollection(MediaCollection::Banner);
        }

        $this->dispatch('saved');

        if (isset($this->profileImage) || $this->removesProfileImage || $user->wasChanged('profile_decoration_id')) {
            $this->dispatch('refresh-profile-image');
            $this->dispatch('refresh-navigation-dropdown');
            $this->profileImage = null;
            $this->removesProfileImage = false;
        }

        if (isset($this->bannerImage) || $this->removesBannerImage || $user->wasChanged('banner_decoration_id')) {
            $this->dispatch('refresh-banner-image');
            $this->bannerImage = null;
            $this->removesBannerImage = false;
        }
    }

    /**
     * Remove the theme of the user's profile.
     *
     * @return void
     */
    public function removeProfileTheme(): void
    {
        $this->user->settings?->update(['profile_theme' => null]);

        $this->dispatch('profile-theme-removed');
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        $decorations = collect(app(ProfileDecorations::class)->choices())->groupBy('kind', true);

        return view('livewire.profile.update-profile-information-form', [
            'profileDecorations' => $decorations->get(ProfileDecorationKind::ProfileImage)?->all() ?? [],
            'bannerDecorations' => $decorations->get(ProfileDecorationKind::Banner)?->all() ?? [],
        ]);
    }
}
