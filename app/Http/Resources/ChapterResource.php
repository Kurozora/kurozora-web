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
     * Expects the chapter's translation to be loaded, the public ID of a live volume in `volume_public_id`,
     * and `is_read` and `read_page` to be set for a signed-in reader.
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
            'number' => $this->resource->number === null ? null : (float) $this->resource->number,
            'displayNumber' => $this->resource->display_number,
            'label' => $this->resource->label,
            'title' => $this->resource->title,
            'synopsis' => $this->resource->synopsis,
            'publishedAt' => $this->resource->published_at?->timestamp,
            'pageCount' => $this->resource->page_count,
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
            'volume' => ['data' => $volumePublicID === null ? [] : [VolumeResourceIdentity::make($volumePublicID)]],
        ];

        return $resource;
    }
}
