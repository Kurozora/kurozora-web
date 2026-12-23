<?php

namespace App\Livewire\Staff;

use App\Enums\MediaCollection;
use App\Models\Achievement;
use App\Models\User;
use App\Services\StaffAccountService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class UserAccount extends Component
{
    /**
     * The yes or no fields of the account.
     *
     * @var string[]
     */
    const array FLAGS = ['is_verified', 'is_early_supporter', 'is_developer', 'is_staff', 'is_pro', 'is_subscribed'];

    /**
     * The user whose account is managed.
     *
     * @var User $user
     */
    #[Locked]
    public User $user;

    /**
     * The values of the account fields.
     *
     * @var array $values
     */
    public array $values = [];

    /**
     * The values the account fields started with.
     *
     * @var array $startingValues
     */
    #[Locked]
    public array $startingValues = [];

    /**
     * Whether the changes were just saved.
     *
     * @var bool $isSaved
     */
    public bool $isSaved = false;

    /**
     * The message about the password reset link.
     *
     * @var string|null $passwordResetStatus
     */
    public ?string $passwordResetStatus = null;

    /**
     * Prepare the component.
     *
     * @param User $user
     *
     * @return void
     */
    public function mount(User $user): void
    {
        abort_unless(auth()->user()?->can('administer'), 403);

        $this->user = $user;
        $this->fillValues();
    }

    /**
     * The names of the yes or no fields.
     *
     * @return array
     */
    #[Computed]
    public function flagNames(): array
    {
        return app(StaffAccountService::class)->accountFlagNames();
    }

    /**
     * The keys of the fields whose value changed.
     *
     * @return array
     */
    #[Computed]
    public function changedKeys(): array
    {
        return array_keys(array_filter($this->values, fn (mixed $value, string $key) => $value !== ($this->startingValues[$key] ?? null), ARRAY_FILTER_USE_BOTH));
    }

    /**
     * The user's profile picture and banner.
     *
     * @return array
     */
    #[Computed]
    public function images(): array
    {
        $this->user->loadMissing('media');

        return [
            MediaCollection::Profile => $this->user->getFirstMediaUrl(MediaCollection::Profile) ?: null,
            MediaCollection::Banner => $this->user->getFirstMediaUrl(MediaCollection::Banner) ?: null,
        ];
    }

    /**
     * The achievements the user unlocked.
     *
     * @return Collection
     */
    #[Computed]
    public function achievements(): Collection
    {
        return app(StaffAccountService::class)->achievements($this->user);
    }

    /**
     * The achievements the user can still be granted.
     *
     * @return Collection
     */
    #[Computed]
    public function grantableAchievements(): Collection
    {
        return app(StaffAccountService::class)->grantableAchievements($this->user);
    }

    /**
     * The user's parent and children accounts.
     *
     * @return array
     */
    #[Computed]
    public function family(): array
    {
        return app(StaffAccountService::class)->family($this->user);
    }

    /**
     * Forget the last save once a field changes again.
     *
     * @return void
     */
    public function updatedValues(): void
    {
        $this->isSaved = false;
    }

    /**
     * Put a field back to the value it started with.
     *
     * @param string $key
     *
     * @return void
     */
    public function undo(string $key): void
    {
        if (array_key_exists($key, $this->startingValues)) {
            $this->values[$key] = $this->startingValues[$key];
            $this->resetErrorBag('values.' . $key);
        }
    }

    /**
     * Put every field back to the value it started with.
     *
     * @return void
     */
    public function discard(): void
    {
        $this->values = $this->startingValues;
        $this->resetErrorBag();
    }

    /**
     * Save the account fields.
     *
     * @return void
     */
    public function save(): void
    {
        abort_unless(auth()->user()?->can('administer'), 403);

        if (empty($this->changedKeys)) {
            return;
        }

        $this->resetErrorBag();
        $staffAccountService = app(StaffAccountService::class);
        $rules = collect($staffAccountService->accountRules($this->user))->mapWithKeys(fn (array $fieldRules, string $key) => ['values.' . $key => $fieldRules])->all();
        $data = $this->validate($rules, [], ['values.username' => __('username'), 'values.email' => __('email')])['values'];

        $staffAccountService->saveAccount($this->user, $data, auth()->user());

        $this->fillValues();
        $this->isSaved = true;
    }

    /**
     * Email the user a link to choose a new password.
     *
     * @return void
     */
    public function sendPasswordReset(): void
    {
        abort_unless(auth()->user()?->can('administer'), 403);

        try {
            app(StaffAccountService::class)->sendPasswordReset($this->user, auth()->user());
        } catch (ValidationException $exception) {
            $this->passwordResetStatus = $exception->validator->errors()->first();
            return;
        }

        $this->passwordResetStatus = __('Sent. The link works for an hour.');
    }

    /**
     * Remove the user's profile picture or banner.
     *
     * @param string $collection
     *
     * @return void
     */
    public function removeImage(string $collection): void
    {
        abort_unless(auth()->user()?->can('administer'), 403);
        app(StaffAccountService::class)->removeImage($this->user, $collection, auth()->user());
        $this->user->unsetRelation('media');
        unset($this->images);
    }

    /**
     * Grant an achievement.
     *
     * @param int $achievementID
     *
     * @return void
     */
    public function grantAchievement(int $achievementID): void
    {
        abort_unless(auth()->user()?->can('administer'), 403);

        app(StaffAccountService::class)->grantAchievement($this->user, Achievement::findOrFail($achievementID), auth()->user());
        unset($this->achievements, $this->grantableAchievements);
    }

    /**
     * Take an achievement away.
     *
     * @param int $achievementID
     *
     * @return void
     */
    public function revokeAchievement(int $achievementID): void
    {
        abort_unless(auth()->user()?->can('administer'), 403);

        app(StaffAccountService::class)->revokeAchievement($this->user, $achievementID, auth()->user());
        unset($this->achievements, $this->grantableAchievements);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.user-account');
    }

    /**
     * Fill the form with the user's current values.
     *
     * @return void
     */
    private function fillValues(): void
    {
        $this->values = [
            'username' => (string) $this->user->username,
            'email' => (string) $this->user->email,
            'biography' => (string) $this->user->biography,
            'subscribed_at' => $this->user->subscribed_at?->format('Y-m-d') ?? '',
            ...collect(self::FLAGS)->mapWithKeys(fn (string $flag) => [$flag => (bool) $this->user->getAttribute($flag)])->all(),
        ];
        $this->startingValues = $this->values;
    }
}
