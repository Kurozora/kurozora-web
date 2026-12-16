<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\CreateEntryRequest;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Game;
use App\Models\Manga;
use App\Models\Person;
use App\Services\ContributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class NewEntryController extends EntryEditingController
{
    /**
     * The kind of entry each path suggests.
     *
     * @var array
     */
    const array ENTRIES = [
        'anime' => Anime::class,
        'manga' => Manga::class,
        'games' => Game::class,
        'people' => Person::class,
        'characters' => Character::class,
    ];

    /**
     * Returns the fields a new entry of the kind can be suggested with.
     *
     * @param string $kind
     *
     * @return JsonResponse
     */
    public function show(string $kind): JsonResponse
    {
        $entryClass = self::ENTRIES[$kind];

        return $this->editEntry(new $entryClass);
    }

    /**
     * Suggests a new entry of the kind, or adds it when the person's changes go live.
     *
     * @param CreateEntryRequest  $request
     * @param string              $kind
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function store(CreateEntryRequest $request, string $kind, ContributionService $contributionService): JsonResponse
    {
        $entryClass = self::ENTRIES[$kind];

        return $this->createEntry($request, new $entryClass, $contributionService);
    }
}
