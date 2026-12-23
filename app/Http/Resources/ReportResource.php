<?php

namespace App\Http\Resources;

use App\Models\Report;
use App\Services\ModerationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Report $resource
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
        $report = $this->resource;

        return [
            'id' => (string) $report->id,
            'type' => 'reports',
            'href' => '',
            'attributes' => [
                'reason' => ModerationService::reasonOf($report),
                'details' => filled($report->details) ? $report->details : null,
                'resolution' => $report->resolution?->description,
                'resolvedBy' => $report->resolved_at === null ? null : ($report->resolvedBy?->username ?? __('Deleted account')),
                'resolvedAt' => $report->resolved_at?->timestamp,
                'createdAt' => $report->created_at?->timestamp,
            ],
            'relationships' => [
                'users' => [
                    'data' => $report->user === null ? [] : UserResourceBasic::collection([$report->user]),
                ],
            ],
        ];
    }
}
