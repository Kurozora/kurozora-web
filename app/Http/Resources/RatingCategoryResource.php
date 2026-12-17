<?php

namespace App\Http\Resources;

use App\Enums\RatingCategory;
use App\Models\RatingCategoryScore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RatingCategoryResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var RatingCategory $resource
     */
    public $resource;

    /**
     * The authenticated user's score in the category.
     *
     * @var RatingCategoryScore|null $categoryScore
     */
    protected ?RatingCategoryScore $categoryScore;

    /**
     * Create a new resource instance.
     *
     * @param RatingCategory           $resource
     * @param RatingCategoryScore|null $categoryScore
     */
    public function __construct(RatingCategory $resource, ?RatingCategoryScore $categoryScore = null)
    {
        parent::__construct($resource);

        $this->categoryScore = $categoryScore;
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
        $resource = RatingCategoryResourceIdentity::make($this->resource)->toArray($request);

        return array_merge($resource, [
            'attributes' => [
                'slug' => $this->resource->slug,
                'name' => $this->resource->name,
                'description' => $this->resource->description,
                'weight' => $this->resource->weight,
                'displayOrder' => $this->resource->displayOrder,
                'score' => $this->categoryScore?->score !== null ? (float) $this->categoryScore->score : null,
                'review' => $this->categoryScore?->review,
            ],
        ]);
    }
}
