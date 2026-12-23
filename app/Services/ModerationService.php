<?php

namespace App\Services;

use App\Enums\MediaCollection;
use App\Enums\ParentalGuideReportReason;
use App\Enums\ReportReason;
use App\Enums\ReportResolution;
use App\Enums\StaffActionKind;
use App\Models\Comment;
use App\Models\FeedMessage;
use App\Models\MediaRating;
use App\Models\ParentalGuideEntry;
use App\Models\Report;
use App\Models\StaffAction;
use App\Models\User;
use App\Support\EntryPresentation;
use App\Support\ModeratedItemCards;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ModerationService
{
    /**
     * The kinds of content moderators look after.
     *
     * @var array
     */
    const array KINDS = [
        'reviews' => MediaRating::class,
        'feed-messages' => FeedMessage::class,
        'comments' => Comment::class,
        'parental-guide' => ParentalGuideEntry::class,
    ];

    /**
     * The key of a kind of content.
     *
     * @param string $modelClass
     *
     * @return string|null
     */
    public static function kindOf(string $modelClass): ?string
    {
        return array_search($modelClass, self::KINDS, true) ?: null;
    }

    /**
     * Returns an item of a kind of content.
     *
     * @param string $kind
     * @param int    $itemID
     *
     * @return Model
     */
    public function item(string $kind, int $itemID): Model
    {
        abort_unless(array_key_exists($kind, self::KINDS), 404);

        return self::KINDS[$kind]::withoutGlobalScopes()
            ->with(ModeratedItemCards::eagerLoads(self::KINDS[$kind]))
            ->findOrFail($itemID);
    }

    /**
     * The items of a kind matching a search, newest first.
     *
     * @param string $kind
     * @param string $search
     *
     * @return Builder
     */
    public function items(string $kind, string $search): Builder
    {
        abort_unless(array_key_exists($kind, self::KINDS), 404);

        $modelClass = self::KINDS[$kind];
        /** @var Model $model */
        $model = new $modelClass;
        $column = ModeratedItemCards::textColumn($modelClass);
        $search = trim($search);

        return ModeratedItemCards::whereWithinTvRating($modelClass::withoutGlobalScopes(), $modelClass)
            ->select($model->qualifyColumn('*'))
            ->selectSub(
                DB::table(Report::TABLE_NAME)
                    ->selectRaw('COUNT(*)')
                    ->where('reportable_type', '=', $model->getMorphClass())
                    ->whereColumn('reportable_id', $model->qualifyColumn('id'))
                    ->whereNull('resolved_at'),
                'open_reports_count'
            )
            ->with(ModeratedItemCards::eagerLoads($modelClass))
            ->when(method_exists($modelClass, 'bootSoftDeletes'), fn ($query) => $query->whereNull($model->qualifyColumn('deleted_at')))
            ->when($kind === 'reviews', fn ($query) => $query->whereNotNull('description')->where('description', '<>', ''))
            ->when($search !== '', fn ($query) => $query->where($column, 'like', '%' . addcslashes($search, '%_\\') . '%'))
            ->orderByDesc($model->qualifyColumn('id'));
    }

    /**
     * The reported items, most recently reported first.
     *
     * @param bool $isResolved
     *
     * @return Builder
     */
    public function reportGroups(bool $isResolved): Builder
    {
        $groups = Report::query()
            ->select(['reportable_type', 'reportable_id'])
            ->selectRaw('MAX(id) as latest_report_id, COUNT(*) as reports_count')
            ->when($isResolved, fn ($query) => $query->whereNotNull('resolved_at'), fn ($query) => $query->whereNull('resolved_at'))
            ->groupBy(['reportable_type', 'reportable_id']);

        return Report::query()
            ->fromSub($groups, Report::TABLE_NAME)
            ->orderByDesc('latest_report_id');
    }

    /**
     * The reports of the given reported items, newest first.
     *
     * @param BaseCollection $groups
     * @param bool           $isResolved
     *
     * @return Collection
     */
    public function reportsOf(BaseCollection $groups, bool $isResolved): Collection
    {
        if ($groups->isEmpty()) {
            return new Collection;
        }

        return Report::query()
            ->with([
                'user' => fn ($query) => $query->select(['id', 'username', 'slug'])->with(EntryPresentation::withImages(MediaCollection::Profile)),
                'resolvedBy:id,username',
            ])
            ->where(function ($query) use ($groups) {
                foreach ($groups as $group) {
                    $query->orWhere(fn ($query) => $query->where('reportable_type', '=', $group->reportable_type)->where('reportable_id', '=', $group->reportable_id));
                }
            })
            ->when($isResolved, fn ($query) => $query->whereNotNull('resolved_at'), fn ($query) => $query->whereNull('resolved_at'))
            ->orderByDesc('id')
            ->get();
    }

    /**
     * The items the given reports are about.
     *
     * @param BaseCollection $groups
     *
     * @return BaseCollection
     */
    public function reportedItems(BaseCollection $groups): BaseCollection
    {
        return $groups
            ->groupBy('reportable_type')
            ->flatMap(function ($typeGroups, string $modelClass) {
                if (!class_exists($modelClass)) {
                    return [];
                }

                return $modelClass::withoutGlobalScopes()
                    ->with(ModeratedItemCards::eagerLoads($modelClass))
                    ->whereKey($typeGroups->pluck('reportable_id')->all())
                    ->get();
            });
    }

    /**
     * Keeps a reported item and closes its open reports.
     *
     * @param string $reportableType
     * @param int    $reportableID
     * @param User   $staffMember
     *
     * @return void
     */
    public function dismissReports(string $reportableType, int $reportableID, User $staffMember): void
    {
        $reports = $this->openReportsOf($reportableType, $reportableID);
        abort_if($reports->isEmpty(), 404);

        DB::transaction(function () use ($reports, $reportableType, $reportableID, $staffMember) {
            $this->resolve($reports, ReportResolution::Dismissed, $staffMember);
            StaffAction::record(StaffActionKind::DismissReport, $reports->first(), $staffMember, ['reportable_type' => $reportableType, 'reportable_id' => $reportableID, 'reports' => $reports->count()]);
        });
    }

    /**
     * Deletes a reported item and closes its open reports.
     *
     * @param string $reportableType
     * @param int    $reportableID
     * @param User   $staffMember
     *
     * @return void
     */
    public function removeReported(string $reportableType, int $reportableID, User $staffMember): void
    {
        $reports = $this->openReportsOf($reportableType, $reportableID);
        abort_if($reports->isEmpty(), 404);

        DB::transaction(function () use ($reports, $staffMember) {
            $reports->first()->reportable()->withoutGlobalScopes()->first()?->delete();
            $this->resolve($reports, ReportResolution::Removed, $staffMember);
        });
    }

    /**
     * The stored type of a kind of content in reports.
     *
     * @param string $kind
     *
     * @return string
     */
    public static function reportableType(string $kind): string
    {
        abort_unless(array_key_exists($kind, self::KINDS), 404);

        return (new (self::KINDS[$kind]))->getMorphClass();
    }

    /**
     * Replaces the text of an item.
     *
     * @param Model  $item
     * @param string $text
     * @param User   $staffMember
     *
     * @return void
     * @throws ValidationException
     */
    public function replaceText(Model $item, string $text, User $staffMember): void
    {
        ModeratedItemCards::replaceText($item, $text, $staffMember);
    }

    /**
     * Turns a flag of an item on or off.
     *
     * @param Model $item
     * @param string $flag
     * @param bool  $isOn
     * @param User  $staffMember
     *
     * @return void
     */
    public function setFlag(Model $item, string $flag, bool $isOn, User $staffMember): void
    {
        abort_unless(array_key_exists($flag, ModeratedItemCards::flagsFor($item::class)), 404);

        if ((bool) $item->getAttribute($flag) === $isOn) {
            return;
        }

        if ($item instanceof MediaRating && $flag === 'is_elevated') {
            $item->setElevated($isOn, $staffMember);
        } else {
            $item->update([$flag => $isOn]);
        }
    }

    /**
     * Deletes an item.
     *
     * @param Model $item
     *
     * @return void
     */
    public function delete(Model $item): void
    {
        $item->delete();
    }

    /**
     * The name of a report's reason.
     *
     * @param Report $report
     *
     * @return string
     */
    public static function reasonOf(Report $report): string
    {
        return match (true) {
            ReportReason::hasValue($report->reason_key) => ReportReason::getDescription($report->reason_key),
            ParentalGuideReportReason::hasValue($report->reason_key) => ParentalGuideReportReason::getDescription($report->reason_key),
            default => (string) $report->reason_key,
        };
    }

    /**
     * The open reports of an item.
     *
     * @param string $reportableType
     * @param int    $reportableID
     *
     * @return Collection
     */
    public function openReportsOf(string $reportableType, int $reportableID): Collection
    {
        return Report::whereNull('resolved_at')
            ->where('reportable_type', '=', $reportableType)
            ->where('reportable_id', '=', $reportableID)
            ->get();
    }

    /**
     * Closes the reports with a resolution.
     *
     * @param iterable $reports
     * @param int      $resolution
     * @param User     $staffMember
     *
     * @return void
     */
    private function resolve(iterable $reports, int $resolution, User $staffMember): void
    {
        foreach ($reports as $report) {
            $report->update([
                'resolution' => $resolution,
                'resolved_by_id' => $staffMember->id,
                'resolved_at' => now(),
            ]);
        }
    }
}
