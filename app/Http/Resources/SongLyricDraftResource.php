<?php

namespace App\Http\Resources;

use App\Models\SongLyricDraft;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SongLyricDraftResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var SongLyricDraft $resource
     */
    public $resource;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->resource->id,
            'type' => 'lyrics-drafts',
            'href' => route('api.songs.edit.lyrics.draft', $this->resource->song_id, false),
            'attributes' => [
                'lyrics' => $this->resource->document,
                'amID' => $this->resource->am_id,
                'updatedAt' => $this->resource->updated_at->timestamp,
            ],
        ];
    }
}
