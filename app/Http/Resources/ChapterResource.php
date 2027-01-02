<?php

namespace App\Http\Resources;

use App\Enums\ChapterKind;
use App\Models\Chapter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChapterResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Chapter $resource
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
        $resource = ChapterResourceIdentity::make($this->resource)->toArray($request);
        $volumePublicID = $this->resource->getAttribute('volume_public_id');

        $resource['attributes'] = [
            'kind' => ChapterKind::getKey((int) $this->resource->kind),
            'number' => $this->resource->number,
            'label' => $this->resource->name,
            'title' => $this->resource->title,
            'originalTitle' => $this->resource->original_title,
            'publishedYear' => $this->resource->published_year,
            'publishedMonth' => $this->resource->published_month,
            'publishedDay' => $this->resource->published_day,
            'pageCount' => $this->resource->page_count,
        ];

        if (auth()->check()) {
            $resource['attributes']['isRead'] = $this->resource->getAttribute('is_read');
            $resource['attributes']['readPage'] = $this->resource->getAttribute('read_page');
        }

        $resource['relationships'] = [
            'literature' => ['data' => [LiteratureResourceIdentity::make($this->resource->manga)]],
            'volume' => ['data' => $volumePublicID === null ? [] : [VolumeResourceIdentity::make($volumePublicID)]],
        ];

        return $resource;
    }
}
