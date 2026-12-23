<?php

namespace App\Services;

use App\Enums\StaffActionKind;
use App\Models\StaffAction;
use App\Models\TimeoutAppeal;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TimeoutAppealService
{
    /**
     * The service that ends timeouts.
     *
     * @var TimeoutService $timeoutService
     */
    private TimeoutService $timeoutService;

    /**
     * Create a new service instance.
     *
     * @param TimeoutService $timeoutService
     */
    public function __construct(TimeoutService $timeoutService)
    {
        $this->timeoutService = $timeoutService;
    }

    /**
     * The waiting or answered appeals, newest first.
     *
     * @param bool $isAnswered
     *
     * @return Builder
     */
    public function appeals(bool $isAnswered): Builder
    {
        return TimeoutAppeal::query()
            ->when($isAnswered, fn ($query) => $query->whereNotNull('responded_at'), fn ($query) => $query->whereNull('responded_at'))
            ->orderByDesc('id');
    }

    /**
     * The number of appeals waiting for a reply.
     *
     * @return int
     */
    public function waitingCount(): int
    {
        return TimeoutAppeal::whereNull('responded_at')->count();
    }

    /**
     * Replies to a waiting appeal and keeps or ends its timeout.
     *
     * @param int    $appealID
     * @param string $response
     * @param bool   $isEndingTimeout
     * @param User   $staffMember
     *
     * @return void
     * @throws ValidationException
     */
    public function answer(int $appealID, string $response, bool $isEndingTimeout, User $staffMember): void
    {
        $appeal = TimeoutAppeal::with('timeout.user')->whereNull('responded_at')->findOrFail($appealID);

        if ($appeal->timeout?->user_id === $staffMember->id) {
            throw ValidationException::withMessages([
                'response' => __('Another staff member has to answer your own appeal.'),
            ]);
        }

        DB::transaction(function () use ($appeal, $response, $isEndingTimeout, $staffMember) {
            $appeal->update([
                'response' => $response,
                'responded_by_id' => $staffMember->id,
                'responded_at' => now(),
            ]);

            $wasRevoked = $isEndingTimeout && $appeal->timeout?->user !== null && $this->timeoutService->revoke($appeal->timeout->user, $staffMember);
            StaffAction::record(StaffActionKind::AnswerAppeal, $appeal, $staffMember, ['user_id' => (int) $appeal->timeout?->user_id, 'revoked' => $wasRevoked]);
        });
    }

    /**
     * Deletes an answered appeal.
     *
     * @param int  $appealID
     * @param User $staffMember
     *
     * @return void
     */
    public function delete(int $appealID, User $staffMember): void
    {
        $appeal = TimeoutAppeal::with('timeout:id,user_id')->whereNotNull('responded_at')->findOrFail($appealID);

        DB::transaction(function () use ($appeal, $staffMember) {
            StaffAction::record(StaffActionKind::DeleteAppeal, $appeal, $staffMember, [
                'user_id' => (int) $appeal->timeout?->user_id,
                'message' => $appeal->message,
                'response' => $appeal->response,
            ]);
            $appeal->delete();
        });
    }
}
