<?php

namespace App\Http\Resources;

use App\Models\Anime;
use App\Models\ContributionChange;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Support\ContributionFormatter;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SuggestionResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var ContributionChange $resource
     */
    public $resource;

    /**
     * The formatter for the page the suggestion is on.
     *
     * @var ContributionFormatter $formatter
     */
    private ContributionFormatter $formatter;

    /**
     * Create a new resource instance.
     *
     * @param ContributionChange    $resource
     * @param ContributionFormatter $formatter
     */
    public function __construct(ContributionChange $resource, ContributionFormatter $formatter)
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
        $resource = SuggestionResourceIdentity::make($this->resource)->toArray($request);
        $suggestion = $this->resource;
        $contribution = $suggestion->contribution;

        return array_merge($resource, [
            'attributes' => [
                'field' => $suggestion->field,
                'name' => $this->formatter->fieldName($contribution, $suggestion),
                'currentValue' => $this->formatter->value($contribution, $suggestion, $this->formatter->currentValue($suggestion)),
                'suggestedValue' => $this->formatter->value($contribution, $suggestion, $suggestion->new_value),
                'importer' => $contribution->importRun->importer->description,
                'entryName' => $this->formatter->entryName($contribution),
                'createdAt' => $suggestion->created_at->timestamp,
            ],
            'relationships' => $this->titleRelationship(),
        ]);
    }

    /**
     * The title the suggestion is about.
     *
     * @return array
     */
    private function titleRelationship(): array
    {
        $modelClass = Relation::getMorphedModel($this->resource->model_type) ?? $this->resource->model_type;

        return match ($modelClass) {
            Anime::class => ['shows' => ['data' => AnimeResourceIdentity::collection([$this->resource->model_id])]],
            Manga::class => ['literatures' => ['data' => LiteratureResourceIdentity::collection([$this->resource->model_id])]],
            Game::class => ['games' => ['data' => GameResourceIdentity::collection([$this->resource->model_id])]],
            LiveAction::class => ['liveActions' => ['data' => LiveActionResourceIdentity::collection([$this->resource->model_id])]],
            default => [],
        };
    }
}
