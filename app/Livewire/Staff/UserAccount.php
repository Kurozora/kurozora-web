<?php

namespace App\Livewire\Staff;

use App\Enums\MediaCollection;
use App\Enums\StaffActionKind;
use App\Models\Achievement;
use App\Models\StaffAction;
use App\Models\User;
use App\Rules\ValidateUserBiography;
use App\Support\EntryPresentation;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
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
        return [
            'is_verified' => __('Verified'),
            'is_early_supporter' => __('Early Supporter'),
            'is_developer' => __('Developer'),
            'is_staff' => __('Staff Badge'),
            'is_pro' => __('Pro'),
            'is_subscribed' => __('Kurozora+'),
        ];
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
        return $this->user->achievements()->with(EntryPresentation::withImages(MediaCollection::Symbol))->orderBy('name')->get();
    }

    /**
     * The achievements the user can still be granted.
     *
     * @return Collection
     */
    #[Computed]
    public function grantableAchievements(): Collection
    {
        return Achievement::whereKeyNot($this->achievements->modelKeys())->with(EntryPresentation::withImages(MediaCollection::Symbol))->orderBy('name')->get();
    }

    /**
     * The user's parent and children accounts.
     *
     * @return array
     */
    #[Computed]
    public function family(): array
    {
        return [
            'parent' => $this->user->parent()->with(EntryPresentation::withImages(MediaCollection::Profile))->first(['id', 'username', 'slug']),
            'children' => $this->user->children()->with(EntryPresentation::withImages(MediaCollection::Profile))->get(['id', 'username', 'slug']),
        ];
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
        $data = $this->validate([
            'values.username' => ['required', 'string', 'max:255', Rule::unique(User::TABLE_NAME, 'username')->ignore($this->user->id)],
            'values.email' => ['required', 'email', 'max:255', Rule::unique(User::TABLE_NAME, 'email')->ignore($this->user->id)],
            'values.biography' => ['bail', new ValidateUserBiography],
            'values.subscribed_at' => ['nullable', 'date'],
            ...collect(self::FLAGS)->mapWithKeys(fn (string $flag) => ['values.' . $flag => ['boolean']])->all(),
        ], [], ['values.username' => __('username'), 'values.email' => __('email')])['values'];

        $previous = $this->user->only(array_keys($data));
        $this->user->forceFill([
            ...$data,
            'biography' => blank($data['biography'] ?? null) ? null : $data['biography'],
            'subscribed_at' => blank($data['subscribed_at'] ?? null) ? null : $data['subscribed_at'],
        ])->save();
        $changes = collect($this->user->getChanges())
            ->except(['updated_at', 'slug'])
            ->map(fn (mixed $value, string $key) => $key === 'email' ? __('changed') : ['old' => $previous[$key] ?? null, 'new' => $value])
            ->all();

        if (!empty($changes)) {
            StaffAction::record(StaffActionKind::UpdateUser, $this->user, auth()->user(), $changes);
        }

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

        $status = Password::broker()->sendResetLink(['email' => $this->user->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            $this->passwordResetStatus = __($status);
            return;
        }

        StaffAction::record(StaffActionKind::SendPasswordReset, $this->user, auth()->user());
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
        abort_unless(in_array($collection, [MediaCollection::Profile, MediaCollection::Banner], true), 404);

        $this->user->clearMediaCollection($collection);
        StaffAction::record(StaffActionKind::RemoveUserImage, $this->user, auth()->user(), ['collection' => $collection]);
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

        $achievement = Achievement::findOrFail($achievementID);
        $this->user->achievements()->syncWithoutDetaching([$achievement->id]);
        StaffAction::record(StaffActionKind::GrantAchievement, $this->user, auth()->user(), ['achievement_id' => $achievement->id]);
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

        if ($this->user->achievements()->detach($achievementID) > 0) {
            StaffAction::record(StaffActionKind::RevokeAchievement, $this->user, auth()->user(), ['achievement_id' => $achievementID]);
        }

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
