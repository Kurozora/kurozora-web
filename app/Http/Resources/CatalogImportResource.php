<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CatalogImportResource extends JsonResource
{
    /**
     * The key of the import.
     *
     * @var string $key
     */
    private string $key;

    /**
     * The values the import's inputs start with.
     *
     * @var array $startingValues
     */
    private array $startingValues;

    /**
     * Create a new resource instance.
     *
     * @param string $key
     * @param array  $import
     * @param array  $startingValues
     */
    public function __construct(string $key, array $import, array $startingValues)
    {
        parent::__construct($import);
        $this->key = $key;
        $this->startingValues = $startingValues;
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
        return [
            'id' => $this->key,
            'type' => 'catalog-imports',
            'attributes' => [
                'name' => $this->resource['name'],
                'detail' => $this->resource['detail'],
                'inputs' => collect($this->resource['inputs'])
                    ->map(function (array $input) {
                        $value = $this->startingValues[$input['key']] ?? null;

                        return [
                            'key' => $input['key'],
                            'name' => $input['name'],
                            'kind' => $input['kind'],
                            'placeholder' => $input['placeholder'],
                            'text' => in_array($input['kind'], ['text', 'number'], true) ? (string) $value : null,
                            'isOn' => $input['kind'] === 'toggle' ? (bool) $value : null,
                            'choices' => $input['kind'] === 'choices'
                                ? collect($input['choices'])->map(fn (array $choice) => [
                                    'value' => $choice['value'],
                                    'name' => $choice['name'],
                                    'isOn' => in_array($choice['value'], (array) $value, true),
                                ])->values()
                                : null,
                        ];
                    })
                    ->values(),
            ],
        ];
    }
}
