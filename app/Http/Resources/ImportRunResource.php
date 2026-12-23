<?php

namespace App\Http\Resources;

use App\Models\ImportRun;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImportRunResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var ImportRun $resource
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
        return [
            'id' => (string) $this->resource->id,
            'type' => 'import-runs',
            'attributes' => [
                'importerName' => $this->resource->importer?->description,
                'name' => $this->resource->name,
                'statusName' => $this->resource->status?->description,
                'startedAt' => $this->resource->started_at?->timestamp,
            ],
            'relationships' => [
                'users' => [
                    'data' => $this->resource->startedBy !== null
                        ? UserResourceBasic::collection([$this->resource->startedBy])
                        : [],
                ],
            ],
        ];
    }
}
