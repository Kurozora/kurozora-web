<?php

namespace App\Http\Resources;

use App\Enums\MediaCollection;
use App\Support\EntryPresentation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StaffTitleResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Model $resource
     */
    public $resource;

    /**
     * The line under the title.
     *
     * @var string $detail
     */
    private string $detail;

    /**
     * Create a new resource instance.
     *
     * @param Model  $resource
     * @param string $detail
     */
    public function __construct(Model $resource, string $detail)
    {
        parent::__construct($resource);
        $this->detail = $detail;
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
        return [
            'id' => (string) $this->resource->getKey(),
            'type' => 'staff-titles',
            'attributes' => [
                'title' => (string) $this->resource->title,
                'detail' => $this->detail,
                'poster' => MediaResource::make(
                    $this->resource->media->where('collection_name', '=', MediaCollection::Poster)
                        ->sortBy('order_column')
                        ->first()
                ),
                'isNSFW' => EntryPresentation::isAboveViewerTvRating($this->resource),
            ],
        ];
    }
}
