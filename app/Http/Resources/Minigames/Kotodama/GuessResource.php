<?php

namespace App\Http\Resources\Minigames\Kotodama;

use App\Models\Minigames\Kotodama\Guess;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GuessResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Guess $resource
     */
    public $resource;

    /**
     * Whether the guess includes its letters.
     *
     * @var bool
     */
    protected bool $includesLetters;

    /**
     * Create a new resource instance.
     *
     * @param Guess $resource
     * @param bool  $includesLetters
     */
    public function __construct(Guess $resource, bool $includesLetters = true)
    {
        parent::__construct($resource);
        $this->includesLetters = $includesLetters;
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
            'position' => (int) $this->resource->position,
            'guess' => $this->includesLetters ? $this->resource->guess : null,
            'feedback' => $this->resource->feedback,
            'createdAt' => $this->resource->created_at?->timestamp,
        ];
    }
}
