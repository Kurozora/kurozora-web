<?php

namespace App\Nova\Filters;

use App\Enums\UserRole as UserRoleEnum;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Laravel\Nova\Filters\BooleanFilter;

class UserRole extends BooleanFilter
{
    /**
     * Apply the filter to the given query.
     *
     * @param Request $request
     * @param Builder  $query
     * @param mixed  $value
     * @return Builder
     */
    public function apply(Request $request, $query, $value): Builder
    {
        $roleFlags = collect($value)
            ->filter()
            ->keys()
            ->reduce(fn (int $roleFlags, int|string $role) => $roleFlags | (int) $role, 0);

        if ($roleFlags === UserRoleEnum::None) {
            return $query;
        }

        return $query->whereRaw('(' . User::TABLE_NAME . '.role_flags & ?) = ?', [$roleFlags, $roleFlags]);
    }

    /**
     * Get the filter's available options.
     *
     * @param Request $request
     * @return array
     */
    public function options(Request $request): array
    {
        return [
            'Moderator' => UserRoleEnum::Moderator,
            'Editor' => UserRoleEnum::Editor,
            'Admin' => UserRoleEnum::Admin,
            'Super Admin' => UserRoleEnum::SuperAdmin,
        ];
    }
}
