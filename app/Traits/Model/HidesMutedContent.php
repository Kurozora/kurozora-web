<?php

namespace App\Traits\Model;

use App\Enums\ReportReason;
use App\Models\Report;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;

trait HidesMutedContent
{
    /**
     * Returns the condition matching what the given user muted or marked as spam.
     *
     * @param User $user
     *
     * @return Closure
     */
    protected function mutedCondition(User $user): Closure
    {
        $pattern = $user->mutedWordsPattern();

        return function (Builder $query) use ($user, $pattern) {
            $query->where($query->qualifyColumn('user_id'), '!=', $user->id)
                ->where(function (Builder $query) use ($user, $pattern) {
                    $query->whereIn($query->qualifyColumn('user_id'), $user->userMutes()->whereMorphedTo('muteable', User::class)->select('muteable_id'))
                        ->orWhereIn($query->qualifyColumn('id'), $user->userMutes()->whereMorphedTo('muteable', static::class)->select('muteable_id'))
                        ->orWhereIn($query->qualifyColumn('id'), Report::where('user_id', '=', $user->id)
                            ->where('reportable_type', '=', $this->getMorphClass())
                            ->where('reason_key', '=', ReportReason::Spam)
                            ->select('reportable_id'))
                        ->when($pattern !== null, function (Builder $query) use ($pattern) {
                            $query->orWhereRaw("REGEXP_LIKE(COALESCE({$query->qualifyColumn('content')}, ''), ?, 'i')", [$pattern]);
                        });
                });
        };
    }
}
