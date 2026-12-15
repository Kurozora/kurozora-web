<?php

namespace App\Http\Resources;

use App\Enums\ChangeStatus;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Support\ContributionFormatter;
use App\Support\ContributionSourceClassifier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContributionResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Contribution $resource
     */
    public $resource;

    /**
     * The formatter for the page the contribution is on.
     *
     * @var ContributionFormatter $formatter
     */
    private ContributionFormatter $formatter;

    /**
     * What staff reviewers see about the contribution.
     *
     * @var array|null $reviewContext
     */
    private ?array $reviewContext;

    /**
     * Create a new resource instance.
     *
     * @param Contribution          $resource
     * @param ContributionFormatter $formatter
     * @param array|null            $reviewContext The author's record, the community votes, and the source's record.
     */
    public function __construct(Contribution $resource, ContributionFormatter $formatter, ?array $reviewContext = null)
    {
        parent::__construct($resource);

        $this->formatter = $formatter;
        $this->reviewContext = $reviewContext;
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        $resource = ContributionResourceIdentity::make($this->resource)->toArray($request);
        $contribution = $this->resource;

        return array_merge($resource, [
            'attributes' => [
                'kind' => $contribution->kind->value,
                'status' => $contribution->status->value,
                'importer' => $contribution->importRun?->importer->description,
                'note' => $contribution->note,
                'sourceURL' => $contribution->source_url,
                'sourceKind' => ContributionSourceClassifier::kind($contribution->source_url, $contribution->relationLoaded('model') ? $contribution->model : null),
                'changes' => $contribution->fieldChanges
                    ->map(fn (ContributionChange $change) => [
                        'id' => (string) $change->id,
                        'field' => $change->field,
                        'name' => $this->formatter->fieldName($contribution, $change),
                        'oldValue' => $this->formatter->value($contribution, $change, $change->old_value),
                        'newValue' => $this->formatter->value($contribution, $change, $change->new_value),
                        'currentValue' => $change->status->is(ChangeStatus::Pending) ? $this->formatter->value($contribution, $change, $this->formatter->currentValue($change)) : null,
                        'status' => $change->status->value,
                        'reviewNote' => $change->review_note,
                        'reviewedAt' => $change->reviewed_at?->timestamp,
                        'isReverted' => $change->reverted_by_change_id !== null,
                    ] + array_filter([
                        'oldImageURLs' => $this->formatter->imageUrls($contribution, $change, $change->old_value),
                        'newImageURLs' => $this->formatter->imageUrls($contribution, $change, $change->new_value),
                    ]) + ($this->reviewContext === null ? [] : [
                        'communityVotes' => $this->reviewContext['voteSummaries'][$change->id] ?? null,
                    ]))
                    ->values()
                    ->all(),
                'createdAt' => $contribution->created_at->timestamp,
            ] + ($this->reviewContext === null ? [] : [
                'authorRecord' => [
                    'tier' => $contribution->user?->effectiveContributorTier()->value,
                    'acceptedCount' => $this->reviewContext['authorRecord']['accepted'] ?? 0,
                    'rejectedOrRevertedCount' => $this->reviewContext['authorRecord']['bad'] ?? 0,
                ],
                'sourceRecord' => $this->reviewContext['sourceRecord'] ?? null,
            ]),
            'relationships' => [
                'users' => [
                    'data' => $contribution->user === null ? [] : UserResourceBasic::collection([$contribution->user]),
                ],
            ],
        ]);
    }
}
