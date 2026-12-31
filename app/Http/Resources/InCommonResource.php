<?php

namespace App\Http\Resources;

use App\Services\TasteMatchService;
use App\Support\ClientKinds;
use App\Traits\ReferencesTitles;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class InCommonResource extends JsonResource
{
    use ReferencesTitles;

    /**
     * The resource instance.
     *
     * @var TasteMatchService $resource
     */
    public $resource;

    /**
     * The sections with their entries.
     *
     * @var Collection $sections
     */
    protected Collection $sections;

    /**
     * Create a new resource instance.
     *
     * @param TasteMatchService $resource
     * @param Collection        $sections
     */
    public function __construct(TasteMatchService $resource, Collection $sections)
    {
        parent::__construct($resource);

        $this->sections = $sections->map(fn (array $section) => [
            ...$section,
            'entries' => $section['entries']
                ->filter(fn (array $entry) => ClientKinds::canShow($entry['title']))
                ->values(),
        ]);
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
        $user = $this->resource->user();

        return [
            'id' => (string) $user->id,
            'type' => 'in-common',
            'href' => route('api.users.in-common', $user, false),
            'attributes' => [
                'count' => $this->resource->count(),
                'alikeCount' => $this->resource->alikeCount(),
                'sectionCounts' => (object) $this->resource->sectionCounts(),
                'sections' => $this->sections->map(fn (array $section) => [
                    'section' => $section['section']->value,
                    'hasMore' => $section['hasMore'],
                    'comparisonCounts' => isset($section['comparisonCounts']) ? (object) $section['comparisonCounts'] : null,
                    'years' => $section['years'] ?? null,
                    'titles' => $section['entries']->map(fn (array $entry) => [
                        ...$this->reference($entry['title']),
                        'rating' => $entry['rating'],
                        'viewerRating' => $entry['viewerRating'],
                        'status' => $entry['status'],
                        'viewerStatus' => $entry['viewerStatus'],
                        'isFavorited' => $entry['isFavorited'],
                        'isViewerFavorited' => $entry['isViewerFavorited'],
                    ]),
                ]),
            ],
            'relationships' => $this->titleRelationships($this->sections->flatMap(fn (array $section) => $section['entries']->pluck('title'))),
        ];
    }
}
