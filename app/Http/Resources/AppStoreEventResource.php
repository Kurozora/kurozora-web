<?php

namespace App\Http\Resources;

use App\Models\AppStoreEvent;
use App\Support\EntryPresentation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppStoreEventResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var AppStoreEvent $resource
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
        $event = $this->resource;
        $name = fn (?string $value) => $value === null ? null : ucwords(strtolower(str_replace('_', ' ', $value)));
        $anime = $event->model;

        return [
            'id' => (string) $event->getKey(),
            'type' => 'app-store-events',
            'attributes' => [
                'referenceName' => (string) $event->reference_name,
                'state' => $name($event->state),
                'badge' => $name($event->badge),
                'deepLink' => $event->deep_link,
                'locales' => array_values((array) ($event->locales?->getArrayCopy() ?? [])),
                'publishesAt' => $event->publishes_at?->timestamp,
                'startsAt' => $event->starts_at?->timestamp,
                'endsAt' => $event->ends_at?->timestamp,
                'submittedAt' => $event->submitted_at?->timestamp,
                'createdAt' => $event->created_at?->timestamp,
                'createdBy' => $event->creator?->username,
                'anime' => $anime === null ? null : StaffTitleResource::make($anime, EntryPresentation::titleDetail($anime)),
            ],
        ];
    }
}
