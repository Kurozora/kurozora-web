<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Resources\CharacterResourceIdentity;
use App\Http\Resources\PersonResourceIdentity;
use App\Http\Resources\SongResourceIdentity;
use App\Http\Resources\StudioResourceIdentity;
use App\Models\Character;
use App\Models\Person;
use App\Models\Song;
use App\Models\Studio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

class EntryRandomController extends Controller
{
    /**
     * Returns a random character.
     *
     * @return JsonResponse
     */
    public function character(): JsonResponse
    {
        return $this->picked(CharacterResourceIdentity::class, Character::randomFirst());
    }

    /**
     * Returns a random person.
     *
     * @return JsonResponse
     */
    public function person(): JsonResponse
    {
        return $this->picked(PersonResourceIdentity::class, Person::randomFirst());
    }

    /**
     * Returns a random song.
     *
     * @return JsonResponse
     */
    public function song(): JsonResponse
    {
        return $this->picked(SongResourceIdentity::class, Song::randomFirst());
    }

    /**
     * Returns a random studio.
     *
     * @return JsonResponse
     */
    public function studio(): JsonResponse
    {
        return $this->picked(StudioResourceIdentity::class, Studio::randomFirst());
    }

    /**
     * The response with a picked entry, or no entries when none exists.
     *
     * @param string     $resourceClass
     * @param Model|null $entry
     *
     * @return JsonResponse
     */
    private function picked(string $resourceClass, ?Model $entry): JsonResponse
    {
        return JSONResult::success([
            'data' => $resourceClass::collection($entry === null ? [] : [$entry]),
        ]);
    }
}
