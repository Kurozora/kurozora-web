<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\CreateEntryRequest;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Game;
use App\Models\Manga;
use App\Models\Franchise;
use App\Models\Genre;
use App\Models\Language;
use App\Models\Person;
use App\Models\Platform;
use App\Models\Player;
use App\Models\Provider;
use App\Models\Song;
use App\Models\StaffRole;
use App\Models\Studio;
use App\Models\Tag;
use App\Models\Theme;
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
        'studios' => Studio::class,
        'genres' => Genre::class,
        'themes' => Theme::class,
        'songs' => Song::class,
        'tags' => Tag::class,
        'franchises' => Franchise::class,
        'staff-roles' => StaffRole::class,
        'languages' => Language::class,
        'platforms' => Platform::class,
        'players' => Player::class,
        'providers' => Provider::class,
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
        abort_unless($entryClass::isContributionEditableBy(auth()->user()), 403);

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
