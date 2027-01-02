<?php

namespace App\Http\Resources;

use App\Enums\MediaCollection;
use App\Enums\VolumeKind;
use App\Models\Volume;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VolumeResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Volume $resource
     */
    public $resource;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        $resource = VolumeResourceIdentity::make($this->resource)->toArray($request);

        $resource['attributes'] = [
            'poster' => MediaResource::make($this->resource->media->where('collection_name', '=', MediaCollection::Poster)->first()),
            'kind' => VolumeKind::getKey((int) $this->resource->kind),
            'number' => $this->resource->number,
            'displayNumber' => $this->resource->label,
            'label' => $this->resource->name,
            'title' => $this->resource->title,
            'synopsis' => $this->resource->synopsis,
            'publishedYear' => $this->resource->published_year,
            'publishedMonth' => $this->resource->published_month,
            'publishedDay' => $this->resource->published_day,
            'isbn' => $this->resource->isbn,
            'pageCount' => $this->resource->page_count,
            'chapterCount' => (int) $this->resource->chapters_count,
        ];

        if (auth()->check()) {
            $resource['attributes']['isRead'] = $this->resource->getAttribute('is_read');
            $resource['attributes']['readPage'] = $this->resource->getAttribute('read_page');
        }

        $resource['relationships'] = [
            'literature' => ['data' => [LiteratureResourceIdentity::make($this->resource->manga)]],
            'chapters' => ['href' => route('api.volumes.chapters', $this->resource, false)],
        ];

        return $resource;
    }
}
