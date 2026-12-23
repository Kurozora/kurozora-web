<?php

namespace App\Http\Resources;

use App\Models\TimeoutAppeal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TimeoutAppealResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var TimeoutAppeal $resource
     */
    public $resource;

    /**
     * Whether to include the details staff see.
     *
     * @var bool $shouldIncludeStaffDetails
     */
    private bool $shouldIncludeStaffDetails = false;

    /**
     * Includes who answered the appeal, the appellant and the timeout.
     *
     * @return self
     */
    public function includingStaffDetails(): self
    {
        $this->shouldIncludeStaffDetails = true;
        return $this;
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
        $resource = [
            'id' => (string) $this->resource->id,
            'type' => 'timeout-appeals',
            'attributes' => [
                'message' => $this->resource->message,
                'response' => $this->resource->response,
                'respondedAt' => $this->resource->responded_at?->timestamp,
                'createdAt' => $this->resource->created_at->timestamp,
                'updatedAt' => $this->resource->updated_at->timestamp,
            ],
        ];

        if ($this->shouldIncludeStaffDetails) {
            $timeout = $this->resource->timeout;
            $resource['attributes']['respondedBy'] = $this->resource->respondedBy?->username;
            $resource['relationships'] = [
                'users' => [
                    'data' => $timeout?->user !== null
                        ? UserResourceBasic::collection([$timeout->user])
                        : [],
                ],
                'timeouts' => [
                    'data' => $timeout !== null
                        ? [TimeoutResource::make($timeout)->includingStaffDetails()]
                        : [],
                ],
            ];
        }

        return $resource;
    }
}
