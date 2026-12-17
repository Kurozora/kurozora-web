<?php

namespace App\Livewire\Staff;

use App\Enums\MediaCollection;
use App\Enums\UserRole;
use App\Models\User;
use App\Support\EntryPresentation;
use App\Traits\Web\Auth\ConfirmsIdentity;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class RolesForm extends Component
{
    use ConfirmsIdentity;

    /**
     * The most accounts the search suggests.
     *
     * @var int
     */
    const int SEARCH_LIMIT = 8;

    /**
     * The search for an account.
     *
     * @var string $search
     */
    public string $search = '';

    /**
     * The account whose roles are being changed.
     *
     * @var int|null $userID
     */
    #[Locked]
    public ?int $userID = null;

    /**
     * The roles picked for the account.
     *
     * @var array $roles
     */
    public array $roles = [];

    /**
     * Whether the account's roles stay suspended.
     *
     * @var bool $isSuspended
     */
    public bool $isSuspended = false;

    /**
     * The owner's current password.
     *
     * @var string $password
     */
    public string $password = '';

    /**
     * Whether the roles were just saved.
     *
     * @var bool $isSaved
     */
    public bool $isSaved = false;

    /**
     * The accounts matching the search.
     *
     * @return Collection
     */
    #[Computed]
    public function matches(): Collection
    {
        $search = trim($this->search);

        if (mb_strlen($search) < 2) {
            return new Collection;
        }

        return EntryPresentation::whereNameMatches(User::query(), ltrim($search, '@'), ['username', 'slug'])
            ->with(EntryPresentation::withImages(MediaCollection::Profile))
            ->limit(self::SEARCH_LIMIT)
            ->get()
            ->reject(fn (User $user) => $user->isSuperAdmin())
            ->values();
    }

    /**
     * The account whose roles are being changed.
     *
     * @return User|null
     */
    #[Computed]
    public function member(): ?User
    {
        return $this->userID === null ? null : User::with(EntryPresentation::withImages(MediaCollection::Profile))->find($this->userID);
    }

    /**
     * The accounts with roles, or with suspended roles.
     *
     * @return Collection
     */
    #[Computed]
    public function staff(): Collection
    {
        return User::where('role_flags', '<>', UserRole::None)
            ->orWhereNotNull('roles_suspended_at')
            ->with(EntryPresentation::withImages(MediaCollection::Profile))
            ->orderBy('username')
            ->get();
    }

    /**
     * Whether each staff member's roles are in effect.
     *
     * @return array
     */
    #[Computed]
    public function states(): array
    {
        return collect([...$this->staff, ...$this->matches, ...array_filter([$this->member])])
            ->mapWithKeys(fn (User $user) => [$user->id => $this->stateOf($user)])
            ->all();
    }

    /**
     * The roles the owner can grant, with their names.
     *
     * @return array
     */
    #[Computed]
    public function grantableRoles(): array
    {
        return [
            UserRole::Moderator => UserRole::getDescription(UserRole::Moderator),
            UserRole::Editor => UserRole::getDescription(UserRole::Editor),
            UserRole::Admin => UserRole::getDescription(UserRole::Admin),
        ];
    }

    /**
     * The number of changes to the account's roles.
     *
     * @return int
     */
    #[Computed]
    public function changeCount(): int
    {
        if ($this->member === null) {
            return 0;
        }

        $changedRoles = count(array_diff($this->roles, $this->currentRoles($this->member))) + count(array_diff($this->currentRoles($this->member), $this->roles));
        $isReinstated = $this->member->roles_suspended_at !== null && !$this->isSuspended;

        return $changedRoles + ($isReinstated ? 1 : 0);
    }

    /**
     * Pick the account whose roles to change.
     *
     * @param int $userID
     *
     * @return void
     */
    public function pick(int $userID): void
    {
        $user = $this->staffMember($userID);

        $this->userID = $user->id;
        $this->roles = $this->currentRoles($user);
        $this->isSuspended = $user->roles_suspended_at !== null;
        $this->search = '';
        $this->password = '';
        $this->isSaved = false;
        $this->resetErrorBag();
        unset($this->member, $this->changeCount);
        $this->dispatch('picked-member');
    }

    /**
     * Put the account's roles back to how they are.
     *
     * @return void
     */
    public function discard(): void
    {
        if ($this->member !== null) {
            $this->pick($this->member->id);
        }
    }

    /**
     * Save the account's roles once the owner confirmed it's them.
     *
     * @return void
     * @throws ValidationException
     */
    public function confirmChange(): void
    {
        $user = $this->staffMember($this->userID);

        if ($this->changeCount === 0) {
            return;
        }

        Validator::make(['roles' => $this->roles], [
            'roles' => ['array'],
            'roles.*' => ['in:' . implode(',', array_keys($this->grantableRoles))],
        ])->validate();

        $this->ensureIdentityIsConfirmed($this->password);

        $roleFlags = array_reduce($this->roles, fn (int $roleFlags, string $role) => $roleFlags | (int) $role, 0);

        if ($roleFlags !== $this->flagsOf($user)) {
            $user->changeRoles($roleFlags, auth()->user());
        }

        if ($user->roles_suspended_at !== null && !$this->isSuspended) {
            $user->reinstateRoles(auth()->user());
        }

        unset($this->staff, $this->states);
        $this->pick($user->id);
        $this->isSaved = true;
    }

    /**
     * Forget the last save once the roles change again.
     *
     * @param string $property
     *
     * @return void
     */
    public function updated(string $property): void
    {
        if (in_array(strtok($property, '.'), ['roles', 'isSuspended'], true)) {
            $this->isSaved = false;
        }
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        $this->authorizeOwner();

        return view('livewire.staff.roles-form');
    }

    /**
     * The roles an account holds, as values.
     *
     * @param User $user
     *
     * @return array
     */
    private function currentRoles(User $user): array
    {
        return collect($user->role_flags?->getFlags() ?? [])
            ->map(fn (UserRole $role) => (string) $role->value)
            ->filter(fn (string $role) => array_key_exists((int) $role, $this->grantableRoles))
            ->sort()
            ->values()
            ->all();
    }

    /**
     * The grantable role flags an account holds.
     *
     * @param User $user
     *
     * @return int
     */
    private function flagsOf(User $user): int
    {
        return array_reduce($this->currentRoles($user), fn (int $roleFlags, string $role) => $roleFlags | (int) $role, 0);
    }

    /**
     * Whether an account's roles are in effect.
     *
     * @param User $user
     *
     * @return string
     */
    private function stateOf(User $user): string
    {
        $roleNames = collect($user->role_flags?->getFlags() ?? [])
            ->filter(fn (UserRole $role) => array_key_exists($role->value, $this->grantableRoles))
            ->map(fn (UserRole $role) => $role->description)
            ->join(', ');

        return match (true) {
            $user->isSuperAdmin() => __('Owner'),
            $roleNames === '' => __('No roles'),
            $user->roles_suspended_at !== null => __(':x, suspended since :y', ['x' => $roleNames, 'y' => $user->roles_suspended_at->toFormattedDateString()]),
            $user->hasStaffSecondFactor() => $roleNames,
            now()->lt(User::STAFF_SECOND_FACTOR_REQUIRED_FROM) => __(':x, needs a second factor by :y', ['x' => $roleNames, 'y' => now()->parse(User::STAFF_SECOND_FACTOR_REQUIRED_FROM)->toFormattedDateString()]),
            default => __(':x, off without a second factor', ['x' => $roleNames]),
        };
    }

    /**
     * The account whose roles the owner is changing.
     *
     * @param int|null $userID
     *
     * @return User
     */
    private function staffMember(?int $userID): User
    {
        $this->authorizeOwner();

        $user = User::findOrFail($userID);
        abort_if($user->isSuperAdmin(), 403);

        return $user;
    }

    /**
     * Stop anyone but the owner.
     *
     * @return void
     */
    private function authorizeOwner(): void
    {
        abort_unless(auth()->user()?->can('manage-roles'), 403);
    }
}
