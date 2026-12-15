<?php

namespace App\Livewire\Staff;

use App\Enums\UserRole;
use App\Models\User;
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
     * The user whose roles are being changed or reinstated.
     *
     * @var int|null $userID
     */
    #[Locked]
    public ?int $userID = null;

    /**
     * The roles chosen for the user.
     *
     * @var array $roles
     */
    public array $roles = [];

    /**
     * The username of an account to give roles to.
     *
     * @var string $username
     */
    public string $username = '';

    /**
     * Whether the owner is confirming a change.
     *
     * @var bool $isConfirming
     */
    public bool $isConfirming = false;

    /**
     * Whether the change being confirmed reinstates suspended roles.
     *
     * @var bool $isReinstating
     */
    #[Locked]
    public bool $isReinstating = false;

    /**
     * The owner's current password.
     *
     * @var string $password
     */
    public string $password = '';

    /**
     * Open the roles of the account with the username.
     *
     * @return void
     * @throws ValidationException
     */
    public function findUser(): void
    {
        $this->authorizeOwner();

        $user = User::where('username', '=', trim($this->username))->first();

        if ($user === null || $user->isSuperAdmin()) {
            throw ValidationException::withMessages([
                'username' => [__('No account other than yours has this username.')],
            ]);
        }

        $this->username = '';
        $this->editRoles($user->id);
    }

    /**
     * Open the roles of a user for changing.
     *
     * @param int $userID
     *
     * @return void
     */
    public function editRoles(int $userID): void
    {
        $user = $this->staffMember($userID);

        $this->userID = $user->id;
        $this->roles = array_map(fn (UserRole $role) => (string) $role->value, $user->role_flags?->getFlags() ?? []);
        $this->openConfirmation(false);
    }

    /**
     * Ask the owner to confirm reinstating a user's suspended roles.
     *
     * @param int $userID
     *
     * @return void
     */
    public function confirmReinstatement(int $userID): void
    {
        $this->userID = $this->staffMember($userID)->id;
        $this->openConfirmation(true);
    }

    /**
     * Apply the change once the owner confirmed it's them.
     *
     * @return void
     * @throws ValidationException
     */
    public function confirmChange(): void
    {
        $user = $this->staffMember($this->userID);

        if (!$this->isReinstating) {
            Validator::make(['roles' => $this->roles], [
                'roles' => ['array'],
                'roles.*' => ['in:' . implode(',', array_keys($this->grantableRoles))],
            ])->validate();
        }

        $this->ensureIdentityIsConfirmed($this->password);

        if ($this->isReinstating) {
            if ($user->roles_suspended_at !== null) {
                $user->reinstateRoles(auth()->user());
            }
        } else {
            $user->changeRoles(array_reduce($this->roles, fn (int $roleFlags, string $role) => $roleFlags | (int) $role, 0), auth()->user());
        }

        $this->password = '';
        $this->isConfirming = false;
        unset($this->staff, $this->states);
    }

    /**
     * Open the confirmation for changing or reinstating roles.
     *
     * @param bool $isReinstating
     *
     * @return void
     */
    private function openConfirmation(bool $isReinstating): void
    {
        $this->isReinstating = $isReinstating;
        $this->password = '';
        $this->resetErrorBag();
        $this->dispatch('confirming-roles');
        $this->isConfirming = true;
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
        $isGracePeriod = now()->lt(User::STAFF_SECOND_FACTOR_REQUIRED_FROM);

        return $this->staff->mapWithKeys(fn (User $user) => [$user->id => match (true) {
            $user->roles_suspended_at !== null => __('Suspended since :x', ['x' => $user->roles_suspended_at->toFormattedDateString()]),
            $user->isSuperAdmin() => __('Owner'),
            $user->hasStaffSecondFactor() => __('Active'),
            $isGracePeriod => __('Needs a second factor by :x', ['x' => now()->parse(User::STAFF_SECOND_FACTOR_REQUIRED_FROM)->toFormattedDateString()]),
            default => __('No second factor, so the roles are off'),
        }])->all();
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

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.roles-form');
    }
}
