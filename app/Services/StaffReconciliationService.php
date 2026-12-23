<?php

namespace App\Services;

use App\Enums\MediaCollection;
use App\Enums\StaffActionKind;
use App\Models\ReconciliationRow;
use App\Models\ReconciliationRun;
use App\Models\ReconciliationUserImpact;
use App\Models\StaffAction;
use App\Models\StoreProduct;
use App\Models\User;
use App\Support\EntryPresentation;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class StaffReconciliationService
{
    /**
     * The runs, newest first.
     *
     * @return Collection
     */
    public function runs(): Collection
    {
        return ReconciliationRun::orderByDesc('id')->get(['id', 'source', 'environment', 'started_at', 'completed_at']);
    }

    /**
     * The newest run's ID.
     *
     * @return int|null
     */
    public function latestRunID(): ?int
    {
        $runID = ReconciliationRun::max('id');

        return $runID === null ? null : (int) $runID;
    }

    /**
     * The people a run affects.
     *
     * @param ReconciliationRun $run
     *
     * @return Collection
     */
    public function impacts(ReconciliationRun $run): Collection
    {
        return ReconciliationUserImpact::where('reconciliation_run_id', '=', $run->id)->orderBy('id')->get();
    }

    /**
     * The accounts with the given UUIDs, by UUID.
     *
     * @param iterable     $uuids
     * @param Closure|null $prepare Adds what the caller needs to the query.
     *
     * @return Collection
     */
    public function usersByUUID(iterable $uuids, ?Closure $prepare = null): Collection
    {
        $query = User::whereIn('uuid', collect($uuids)->filter()->unique()->values()->all());

        if ($prepare === null) {
            $query->with(EntryPresentation::withImages(MediaCollection::Profile))->select(['id', 'uuid', 'username', 'slug']);
        } else {
            $prepare($query);
        }

        return $query->get()->keyBy('uuid');
    }

    /**
     * The query of a run's purchases and notifications with a status.
     *
     * @param ReconciliationRun $run
     * @param string            $status
     *
     * @return Builder
     */
    public function rows(ReconciliationRun $run, string $status): Builder
    {
        return ReconciliationRow::where('reconciliation_run_id', '=', $run->id)
            ->where('status', '=', $status)
            ->orderBy('id')
            ->select(['id', 'source', 'user_id', 'original_transaction_id', 'transaction_id', 'product_id', 'notification_uuid', 'status', 'payload']);
    }

    /**
     * The names of the store products by product ID.
     *
     * @return array
     */
    public function productNames(): array
    {
        return StoreProduct::pluck('name', 'product_id')->all();
    }

    /**
     * The names of the statuses a purchase or notification can have.
     *
     * @return array
     */
    public function statusNames(): array
    {
        return [
            ReconciliationRow::STATUS_MISSING => __('Missing Here'),
            ReconciliationRow::STATUS_ORPHAN => __('Only Here'),
            ReconciliationRow::STATUS_PRESENT => __('In Both'),
        ];
    }

    /**
     * Adds a person's missing purchases from Apple, and records it.
     *
     * @param int  $impactID
     * @param User $user
     *
     * @return ReconciliationUserImpact
     */
    public function apply(int $impactID, User $user): ReconciliationUserImpact
    {
        abort_unless($user->can('manage-store'), 403);

        $impact = ReconciliationUserImpact::findOrFail($impactID);
        $isApplied = app(ReconciliationImpactService::class)->apply($impact);
        $impact->refresh();

        StaffAction::record(StaffActionKind::ApplyReconciliationImpact, $impact, $user, [
            'applied' => $isApplied,
            'count' => $impact->applied_count,
            'error' => $impact->applied_error,
        ]);

        return $impact;
    }
}
