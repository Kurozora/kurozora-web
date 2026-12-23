<?php

namespace App\Http\Resources;

use App\Models\Report;
use App\Services\ModerationService;
use App\Support\ModeratedItemCards;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class ReportedItemResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Report $resource
     */
    public $resource;

    /**
     * The reported item.
     *
     * @var Model|null $item
     */
    private ?Model $item;

    /**
     * The item as the card the staff pages show.
     *
     * @var array|null $card
     */
    private ?array $card;

    /**
     * The reports of the item.
     *
     * @var Collection $reports
     */
    private Collection $reports;

    /**
     * Create a new resource instance.
     *
     * @param Report     $resource The group of reports.
     * @param Model|null $item
     * @param array|null $card
     * @param Collection $reports
     */
    public function __construct(Report $resource, ?Model $item, ?array $card, Collection $reports)
    {
        parent::__construct($resource);
        $this->item = $item;
        $this->card = $card;
        $this->reports = $reports;
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        $group = $this->resource;
        $modelClass = Relation::getMorphedModel($group->reportable_type) ?? $group->reportable_type;

        return [
            'id' => (string) $group->reportable_id,
            'type' => 'reported-items',
            'href' => '',
            'attributes' => [
                'kind' => ModerationService::kindOf($modelClass),
                'kindName' => ModeratedItemCards::kindName($modelClass),
                'isRemoved' => $this->item === null,
                'reportsCount' => (int) $group->reports_count,
            ],
            'relationships' => [
                'moderatedItems' => [
                    'data' => $this->item === null || $this->card === null ? [] : [new ModeratedItemResource($this->item, $this->card)],
                ],
                'reports' => [
                    'data' => ReportResource::collection($this->reports),
                ],
            ],
        ];
    }
}
