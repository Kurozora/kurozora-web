<?php

namespace App\Http\Resources;

use App\Support\LibraryCard;
use App\Support\ShareCardContent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LibraryCardResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var LibraryCard $resource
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
        $content = new ShareCardContent($this->resource->user, library: $this->resource);
        $attributes = $content->forClient();
        $options = fn (array $names) => array_map(
            fn (int $value, string $name) => ['value' => $value, 'name' => $name],
            array_keys($names),
            $names
        );

        return [
            'id' => $this->resource->user->id . '-' . $this->resource->kind,
            'type' => 'library-cards',
            'href' => route('api.users.library.card', ['user' => $this->resource->user, 'kind' => $this->resource->kind], false),
            'attributes' => [
                ...$attributes,
                'library' => [
                    ...$attributes['library'],
                    'hasPickedTitles' => !$this->resource->isAutomatic,
                    'hasPickedNumbers' => $this->resource->hasPickedNumbers,
                    'statusOptions' => $options($this->resource->statusOptions()),
                    'numberOptions' => $options($this->resource->numberOptions()),
                ],
            ],
        ];
    }
}
