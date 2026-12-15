<?php

namespace App\Models;

use App\Enums\StaffActionKind;
use App\Enums\UserRole;
use App\Support\OwnerAlert;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StaffAction extends KModel
{
    // Table name
    const string TABLE_NAME = 'staff_actions';
    protected $table = self::TABLE_NAME;

    /**
     * The name of the "updated at" column.
     *
     * @var string|null
     */
    const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'action' => StaffActionKind::class,
            'details' => 'array',
        ];
    }

    /**
     * Record each role granted to or removed from the user.
     *
     * @param User      $user
     * @param int       $previousRoleFlags
     * @param User|null $changedBy
     *
     * @return void
     */
    public static function recordRoleChanges(User $user, int $previousRoleFlags, ?User $changedBy): void
    {
        $roleFlags = $user->role_flags?->value ?? UserRole::None;
        $changedRoles = UserRole::fromValue($roleFlags ^ $previousRoleFlags)->getFlags();
        $changes = [];

        foreach ($changedRoles as $role) {
            $isGranted = ($roleFlags & $role->value) !== 0;
            $changes[] = ($isGranted ? 'Granted ' : 'Removed ') . $role->description;

            static::record($isGranted ? StaffActionKind::GrantRole : StaffActionKind::RemoveRole, $user, $changedBy, [
                'role' => $role->value,
            ]);
        }

        if (!empty($changes)) {
            OwnerAlert::send('Staff roles changed.', [
                'user' => $user->username . ' (ID: ' . $user->id . ')',
                'changes' => $changes,
                'changed_by' => $changedBy === null ? null : $changedBy->username . ' (ID: ' . $changedBy->id . ')',
            ]);
        }
    }

    /**
     * Record a staff action taken on the subject.
     *
     * @param int           $action
     * @param Model         $subject
     * @param User|int|null $takenBy
     * @param array|null    $details
     *
     * @return static
     */
    public static function record(int $action, Model $subject, User|int|null $takenBy, ?array $details = null): static
    {
        return static::create([
            'user_id' => $takenBy instanceof User ? $takenBy->id : $takenBy,
            'action' => $action,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'details' => $details,
        ]);
    }

    /**
     * The staff member who took the action.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The record the action was taken on.
     *
     * @return MorphTo
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
