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
     * Expects the volume's media, translation and chapter count to be loaded, and `is_read` and `read_page` to be set for a signed-in reader.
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
            'displayNumber' => $this->resource->display_number,
            'label' => $this->resource->label,
            'title' => $this->resource->title,
            'synopsis' => $this->resource->synopsis,
            'releasedAt' => $this->resource->released_at?->timestamp,
            'isbn' => $this->resource->isbn,
            'pageCount' => $this->resource->page_count,
            'chapterCount' => (int) $this->resource->chapters_count,
            'isNSFW' => (bool) $this->resource->is_nsfw,
            'isVerified' => (bool) $this->resource->is_verified,
        ];

        if (auth()->check()) {
            // Null when the manga isn't in the reader's library.
            $resource['attributes']['isRead'] = $this->resource->getAttribute('is_read');
            // The page the reader is on while reading it, if any.
            $resource['attributes']['readPage'] = $this->resource->getAttribute('read_page');
        }

        $resource['relationships'] = [
            'literature' => ['data' => [LiteratureResourceIdentity::make($this->resource->manga)]],
            'chapters' => ['href' => route('api.volumes.chapters', $this->resource, false)],
        ];

        return $resource;
    }
}
