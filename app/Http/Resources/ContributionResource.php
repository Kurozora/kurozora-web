<?php

namespace App\Http\Resources;

use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Support\ContributionFormatter;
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
     * Create a new resource instance.
     *
     * @param Contribution          $resource
     * @param ContributionFormatter $formatter
     */
    public function __construct(Contribution $resource, ContributionFormatter $formatter)
    {
        parent::__construct($resource);

        $this->formatter = $formatter;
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
                'importer' => $contribution->importRun?->importer->description,
                'note' => $contribution->note,
                'sourceURL' => $contribution->source_url,
                'changes' => $contribution->fieldChanges
                    ->map(fn (ContributionChange $change) => [
                        'id' => (string) $change->id,
                        'field' => $change->field,
                        'name' => $this->formatter->fieldName($contribution, $change),
                        'oldValue' => $this->formatter->value($contribution, $change, $change->old_value),
                        'newValue' => $this->formatter->value($contribution, $change, $change->new_value),
                        'isReverted' => $change->reverted_by_change_id !== null,
                    ])
                    ->values()
                    ->all(),
                'createdAt' => $contribution->created_at->timestamp,
            ],
            'relationships' => [
                'users' => [
                    'data' => $contribution->user === null ? [] : UserResourceBasic::collection([$contribution->user]),
                ],
            ],
        ]);
    }
}
