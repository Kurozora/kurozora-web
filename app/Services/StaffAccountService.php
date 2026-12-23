<?php

namespace App\Services;

use App\Enums\ChangeStatus;
use App\Enums\MediaCollection;
use App\Enums\StaffActionKind;
use App\Enums\UserRole;
use App\Models\Achievement;
use App\Models\ContributionChange;
use App\Models\StaffAction;
use App\Models\Timeout;
use App\Models\User;
use App\Rules\ValidateUserBiography;
use App\Support\ContributionFormatter;
use App\Support\EntryPresentation;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffAccountService
{
    /**
     * The accounts matching a search, closest match first.
     *
     * @param string       $search
     * @param bool         $isUnconfirmedOnly
     * @param bool         $canSeeEmail
     * @param Closure|null $prepare
     *
     * @return Builder
     */
    public function accounts(string $search, bool $isUnconfirmedOnly, bool $canSeeEmail, ?Closure $prepare = null): Builder
    {
        $search = ltrim(trim($search), '@');
        $accounts = User::query()
            ->when($isUnconfirmedOnly && $canSeeEmail, fn ($query) => $query->whereNull('email_verified_at'));

        if ($search === '') {
            return $accounts->when($prepare !== null, $prepare)->orderByDesc('id');
        }

        $prefix = addcslashes($search, '%_\\') . '%';
        $like = '%' . $prefix;
        $columns = $canSeeEmail ? ['username', 'slug', 'email'] : ['username', 'slug'];
        $isExact = implode(' or ', array_map(fn (string $column) => $column . ' = ?', $columns));
        $isPrefix = implode(' or ', array_map(fn (string $column) => $column . ' like ?', $columns));
        $rankedAccounts = $accounts
            ->select(User::TABLE_NAME . '.*')
            ->selectRaw('case when ' . $isExact . ' then 0 when ' . $isPrefix . ' then 1 else 2 end as match_rank', [
                ...array_fill(0, count($columns), $search),
                ...array_fill(0, count($columns), $prefix),
            ])
            ->where(function ($query) use ($columns, $like) {
                foreach ($columns as $column) {
                    $query->orWhere($column, 'like', $like);
                }
            })
            ->when($prepare !== null, $prepare);

        return User::query()
            ->fromSub($rankedAccounts, User::TABLE_NAME)
            ->setEagerLoads($rankedAccounts->getEagerLoads())
            ->orderBy('match_rank')
            ->orderByDesc('id');
    }

    /**
     * The names of the account's yes or no fields.
     *
     * @return array
     */
    public function accountFlagNames(): array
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
     * The names of the user's staff roles.
     *
     * @param User $user
     *
     * @return string[]
     */
    public function roleNames(User $user): array
    {
        return collect($user->role_flags?->getFlags() ?? [])
            ->reject(fn (UserRole $role) => $role->value === UserRole::None)
            ->map(fn (UserRole $role) => $role->description)
            ->values()
            ->all();
    }

    /**
     * The names of the roles the owner can grant.
     *
     * @return array
     */
    public function grantableRoleNames(): array
    {
        return [
            UserRole::Moderator => UserRole::getDescription(UserRole::Moderator),
            UserRole::Editor => UserRole::getDescription(UserRole::Editor),
            UserRole::Admin => UserRole::getDescription(UserRole::Admin),
        ];
    }

    /**
     * The line describing where the user stands with their roles.
     *
     * @param User $user
     *
     * @return string
     */
    public function roleState(User $user): string
    {
        $grantableRoleNames = $this->grantableRoleNames();
        $roleNames = collect($user->role_flags?->getFlags() ?? [])
            ->filter(fn (UserRole $role) => array_key_exists($role->value, $grantableRoleNames))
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
     * Where the user stands as a contributor.
     *
     * @param User $user
     *
     * @return array
     */
    public function contributorSummary(User $user): array
    {
        $counts = ContributionChange::whereRelation('contribution', function ($query) use ($user) {
            $query->where('user_id', '=', $user->id)
                ->whereNull('import_run_id');
        })
            ->selectRaw('status, COUNT(*) AS count')
            ->groupBy('status')
            ->pluck('count', 'status');

        return [
            'tier' => $user->effectiveContributorTier()->description,
            'earnedTier' => $user->contributor_tier?->description,
            'pending' => (int) ($counts[ChangeStatus::Pending] ?? 0),
            'applied' => (int) ($counts[ChangeStatus::Applied] ?? 0),
            'rejected' => (int) ($counts[ChangeStatus::Rejected] ?? 0),
        ];
    }

    /**
     * The number of changes a rollback from a date would revert and withdraw.
     *
     * @param User   $user
     * @param Carbon $since
     *
     * @return array
     */
    public function rollbackCounts(User $user, Carbon $since): array
    {
        return [
            'reverted' => app(ContributionService::class)->rollbackChanges($user, $since)->count(),
            'withdrawn' => ContributionChange::awaitingReview()
                ->whereRelation('contribution', 'user_id', '=', $user->id)
                ->count(),
        ];
    }

    /**
     * The title and field of each change a rollback left in place.
     *
     * @param Collection $skippedChanges
     *
     * @return array
     */
    public function describeSkippedChanges(Collection $skippedChanges): array
    {
        $formatter = ContributionFormatter::forChanges($skippedChanges);

        return $skippedChanges
            ->map(fn (ContributionChange $change) => [
                'id' => (string) $change->id,
                'title' => $formatter->entryName($change->contribution),
                'field' => $formatter->fieldName($change->contribution, $change),
            ])
            ->values()
            ->all();
    }

    /**
     * The user's timeout in effect.
     *
     * @param User $user
     *
     * @return Timeout|null
     */
    public function activeTimeout(User $user): ?Timeout
    {
        return $user->timeouts()
            ->active()
            ->with('issuedBy:id,username')
            ->latest('id')
            ->first();
    }

    /**
     * Why the staff member can't put the user in a timeout.
     *
     * @param User $user
     * @param User $staffMember
     *
     * @return string|null
     */
    public function timeoutBlocker(User $user, User $staffMember): ?string
    {
        return match (true) {
            $user->id === $staffMember->id => __('You can’t time yourself out.'),
            $user->holdsUserRoles() => __('Staff accounts can’t be timed out. Remove their roles first.'),
            default => null,
        };
    }

    /**
     * The user's parent and children accounts.
     *
     * @param User $user
     *
     * @return array
     */
    public function family(User $user): array
    {
        return [
            'parent' => $user->parent()->with(EntryPresentation::withImages(MediaCollection::Profile))->first(['id', 'username', 'slug']),
            'children' => $user->children()->with(EntryPresentation::withImages(MediaCollection::Profile))->get(['id', 'username', 'slug']),
        ];
    }

    /**
     * The achievements the user unlocked.
     *
     * @param User $user
     *
     * @return Collection
     */
    public function achievements(User $user): Collection
    {
        return $user->achievements()->with(EntryPresentation::withImages(MediaCollection::Symbol))->orderBy('name')->get();
    }

    /**
     * The achievements the user can still be granted.
     *
     * @param User $user
     *
     * @return Collection
     */
    public function grantableAchievements(User $user): Collection
    {
        return Achievement::whereNotIn('id', $user->achievements()->select(Achievement::TABLE_NAME . '.id'))
            ->with(EntryPresentation::withImages(MediaCollection::Symbol))
            ->orderBy('name')
            ->get();
    }

    /**
     * The rules of the account fields admins manage.
     *
     * @param User $user
     *
     * @return array
     */
    public function accountRules(User $user): array
    {
        return [
            'username' => ['sometimes', 'required', 'string', 'max:255', Rule::unique(User::TABLE_NAME, 'username')->ignore($user->id)],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique(User::TABLE_NAME, 'email')->ignore($user->id)],
            'biography' => ['sometimes', 'bail', new ValidateUserBiography],
            'subscribed_at' => ['sometimes', 'nullable', 'date'],
            ...collect(array_keys($this->accountFlagNames()))->mapWithKeys(fn (string $flag) => [$flag => ['sometimes', 'boolean']])->all(),
        ];
    }

    /**
     * Saves validated account fields and records what changed.
     *
     * @param User  $user
     * @param array $values
     * @param User  $staffMember
     *
     * @return void
     */
    public function saveAccount(User $user, array $values, User $staffMember): void
    {
        $values = Arr::only($values, ['username', 'email', 'biography', 'subscribed_at', ...array_keys($this->accountFlagNames())]);

        if (array_key_exists('biography', $values)) {
            $values['biography'] = blank($values['biography']) ? null : $values['biography'];
        }

        if (array_key_exists('subscribed_at', $values)) {
            $values['subscribed_at'] = blank($values['subscribed_at']) ? null : $values['subscribed_at'];
        }

        $previous = $user->only(array_keys($values));
        $user->forceFill($values)->save();
        $changes = collect($user->getChanges())
            ->except(['updated_at', 'slug'])
            ->map(fn (mixed $value, string $key) => $key === 'email' ? __('changed') : ['old' => $previous[$key] ?? null, 'new' => $value])
            ->all();

        if (!empty($changes)) {
            StaffAction::record(StaffActionKind::UpdateUser, $user, $staffMember, $changes);
        }
    }

    /**
     * Emails the user a link to choose a new password.
     *
     * @param User $user
     * @param User $staffMember
     *
     * @return void
     * @throws ValidationException
     */
    public function sendPasswordReset(User $user, User $staffMember): void
    {
        $status = Password::broker()->sendResetLink(['email' => $user->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        StaffAction::record(StaffActionKind::SendPasswordReset, $user, $staffMember);
    }

    /**
     * Removes the user's profile picture or banner.
     *
     * @param User   $user
     * @param string $collection
     * @param User   $staffMember
     *
     * @return void
     */
    public function removeImage(User $user, string $collection, User $staffMember): void
    {
        abort_unless(in_array($collection, [MediaCollection::Profile, MediaCollection::Banner], true), 404);

        $user->clearMediaCollection($collection);
        StaffAction::record(StaffActionKind::RemoveUserImage, $user, $staffMember, ['collection' => $collection]);
    }

    /**
     * Grants the user an achievement.
     *
     * @param User        $user
     * @param Achievement $achievement
     * @param User        $staffMember
     *
     * @return void
     */
    public function grantAchievement(User $user, Achievement $achievement, User $staffMember): void
    {
        $user->achievements()->syncWithoutDetaching([$achievement->id]);
        StaffAction::record(StaffActionKind::GrantAchievement, $user, $staffMember, ['achievement_id' => $achievement->id]);
    }

    /**
     * Takes an achievement away from the user.
     *
     * @param User $user
     * @param int  $achievementID
     * @param User $staffMember
     *
     * @return void
     */
    public function revokeAchievement(User $user, int $achievementID, User $staffMember): void
    {
        if ($user->achievements()->detach($achievementID) > 0) {
            StaffAction::record(StaffActionKind::RevokeAchievement, $user, $staffMember, ['achievement_id' => $achievementID]);
        }
    }
}
