<?php

namespace App\Processors\MAL;

use App\Enums\CastRole;
use App\Enums\Importer;
use App\Enums\Language;
use App\Enums\StaffRole;
use App\Events\BareBonesCharacterAdded;
use App\Events\BareBonesPersonAdded;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Person;
use App\Models\Season;
use App\Models\UnmappedImportValue;
use App\Services\ContributionService;
use App\Spiders\MAL\Models\EpisodeCharacterItem;
use Illuminate\Support\Collection;
use RoachPHP\ItemPipeline\ItemInterface;
use RoachPHP\ItemPipeline\Processors\CustomItemProcessor;

final class EpisodeCharacterProcessor extends CustomItemProcessor
{
    /**
     * The names of the current episode that no enum case matches.
     *
     * @var array
     */
    private array $unmappedNames = [];

    /**
     * @return array<int, class-string<ItemInterface>>
     */
    protected function getHandledItemClasses(): array
    {
        return [
            EpisodeCharacterItem::class
        ];
    }

    public function processItem(ItemInterface $item): ItemInterface
    {
        $malID = $item->get('id');
        $episodeNumber = (int) $item->get('episodeNumber');
        $logPrefix = '[MAL_ID:ANIME:' . $malID . ':EPISODE:' . $episodeNumber . ']';
        $cast = collect($item->get('cast'));
        $staff = collect($item->get('staff'));

        if ($cast->isEmpty() && $staff->isEmpty()) {
            logger()->channel('stderr')->debug('ℹ️ ' . $logPrefix . ' No characters or staff listed');
            return $item;
        }

        $anime = Anime::withoutGlobalScopes()
            ->firstWhere('mal_id', '=', $malID);

        if (empty($anime)) {
            logger()->channel('stderr')->error('❌ ' . $logPrefix . ' Missing anime; skipping episode.');
            return $item;
        }

        $episode = $this->findEpisode($anime, $episodeNumber);

        if (empty($episode)) {
            logger()->channel('stderr')->error('❌ ' . $logPrefix . ' No matching episode; skipping.');
            return $item;
        }

        logger()->channel('stderr')->info('🔄 ' . $logPrefix . ' Processing ' . $cast->count() . ' characters and ' . $staff->count() . ' staff for episode ' . $episode->id);

        $this->unmappedNames = [
            CastRole::class => [],
            Language::class => [],
            StaffRole::class => [],
        ];
        $this->addCast($anime, $episode, $cast, $logPrefix);
        $this->addStaff($episode, $staff, $logPrefix);
        UnmappedImportValue::sync($episode, Importer::MyAnimeList(), $this->unmappedNames);

        logger()->channel('stderr')->info('✅️ ' . $logPrefix . ' Done processing episode');
        return $item;
    }

    /**
     * Find the episode at the given position in the anime's episode order.
     *
     * @param Anime $anime
     * @param int   $position
     *
     * @return Episode|null
     */
    private function findEpisode(Anime $anime, int $position): ?Episode
    {
        $seasonIDs = Season::withoutGlobalScopes()
            ->where('anime_id', '=', $anime->id)
            ->where('number', '>', 0)
            ->whereNull('deleted_at')
            ->orderBy('number')
            ->pluck('id');
        $lastNumbers = Episode::withoutGlobalScopes()
            ->whereIn('season_id', $seasonIDs->all())
            ->whereNull('deleted_at')
            ->groupBy('season_id')
            ->selectRaw('season_id, MAX(number) as last_number')
            ->pluck('last_number', 'season_id');
        $offset = 0;

        foreach ($seasonIDs as $seasonID) {
            $lastNumber = (int) $lastNumbers->get($seasonID, 0);

            if ($position <= $offset + $lastNumber) {
                return Episode::withoutGlobalScopes()
                    ->where('season_id', '=', $seasonID)
                    ->where('number', '=', $position - $offset)
                    ->whereNull('deleted_at')
                    ->first();
            }

            $offset += $lastNumber;
        }

        return null;
    }

    /**
     * Link the characters and voice actors MAL lists to the episode.
     *
     * A character listed without voice actors gets the anime's Japanese one when there is only one.
     *
     * @param Anime      $anime
     * @param Episode    $episode
     * @param Collection $cast
     * @param string     $logPrefix
     *
     * @return void
     */
    private function addCast(Anime $anime, Episode $episode, Collection $cast, string $logPrefix): void
    {
        if ($cast->isEmpty()) {
            return;
        }

        $characters = $this->characters($cast);
        $actors = $cast->pluck('actors')->collapse();
        $people = $this->people($actors);
        $languages = $actors->pluck('language')
            ->filter()
            ->unique()
            ->mapWithKeys(fn (string $languageName) => [$languageName => Language::fromName($languageName)]);
        $unmappedLanguages = $languages->filter(fn (?Language $language) => $language === null)->keys();

        if ($unmappedLanguages->isNotEmpty()) {
            logger()->channel('stderr')->warning('🧩 ' . $logPrefix . ' Holding unmapped cast languages: ' . $unmappedLanguages->implode(', '));
            $this->unmappedNames[Language::class] = $unmappedLanguages->all();
        }

        $castRoles = $cast->map(fn (array $entry) => $this->castRoleName($entry['cast_role']))
            ->unique()
            ->mapWithKeys(fn (string $name) => [$name => CastRole::fromName($name)]);
        $unmappedCastRoles = $castRoles->filter(fn (?CastRole $castRole) => $castRole === null)->keys();
        $castEntries = [];

        if ($unmappedCastRoles->isNotEmpty()) {
            logger()->channel('stderr')->warning('🧩 ' . $logPrefix . ' Holding unmapped cast roles: ' . $unmappedCastRoles->implode(', '));
            $this->unmappedNames[CastRole::class] = $unmappedCastRoles->all();
        }

        $silentCharacterIDs = $cast->filter(fn (array $entry) => empty($entry['actors']))
            ->map(fn (array $entry) => $characters->get($entry['character']['id'])?->id)
            ->filter();
        $soleCastings = $anime->soleCastings($silentCharacterIDs, Language::Japanese);

        $cast->each(function (array $entry) use ($characters, $people, $languages, $castRoles, $soleCastings, &$castEntries) {
            $character = $characters->get($entry['character']['id']);
            $castRole = $castRoles->get($this->castRoleName($entry['cast_role']));

            if (empty($character) || $castRole === null) {
                return;
            }

            $performances = collect($entry['actors'])
                ->map(function (array $actor) use ($character, $people, $languages) {
                    $person = $people->get($actor['id']);
                    $language = $languages->get($actor['language'] ?? '');

                    if (empty($person) || empty($language)) {
                        return null;
                    }

                    return [
                        'character_id' => $character->id,
                        'person_id' => $person->id,
                        'language_id' => $language->value,
                    ];
                })
                ->filter();

            if ($performances->isEmpty()) {
                $soleCasting = empty($entry['actors']) ? $soleCastings->get($character->id) : null;

                $performances->push([
                    'character_id' => $character->id,
                    'person_id' => $soleCasting?->person_id,
                    'language_id' => $soleCasting?->language_id,
                ]);
            }

            foreach ($performances as $performance) {
                $castEntries[] = $performance + ['cast_role_id' => $castRole->value];
            }
        });

        app(ContributionService::class)->importListAdditions($episode, 'cast', $castEntries, Importer::MyAnimeList);
    }

    /**
     * Link the staff MAL lists to the episode.
     *
     * @param Episode    $episode
     * @param Collection $staff
     * @param string     $logPrefix
     *
     * @return void
     */
    private function addStaff(Episode $episode, Collection $staff, string $logPrefix): void
    {
        if ($staff->isEmpty()) {
            return;
        }

        $people = $this->people($staff);
        $staffRoles = $staff->flatMap(fn (array $member) => $this->staffRoleNames($member['role']))
            ->unique()
            ->mapWithKeys(fn (string $name) => [$name => StaffRole::fromName($name)]);
        $unmappedStaffRoles = $staffRoles->filter(fn (?StaffRole $staffRole) => $staffRole === null)->keys();
        $staffEntries = [];

        if ($unmappedStaffRoles->isNotEmpty()) {
            logger()->channel('stderr')->warning('🧩 ' . $logPrefix . ' Holding unmapped staff roles: ' . $unmappedStaffRoles->implode(', '));
            $this->unmappedNames[StaffRole::class] = $unmappedStaffRoles->all();
        }

        $staff->each(function (array $member) use ($people, $staffRoles, &$staffEntries) {
            $person = $people->get($member['id']);

            if (empty($person)) {
                return;
            }

            foreach ($this->staffRoleNames($member['role']) as $roleName) {
                $staffRole = $staffRoles->get($roleName);

                if ($staffRole === null) {
                    continue;
                }

                $staffEntries[] = [
                    'person_id' => $person->id,
                    'staff_role_id' => $staffRole->value,
                ];
            }
        });

        app(ContributionService::class)->importListAdditions($episode, 'staff', $staffEntries, Importer::MyAnimeList);
    }

    /**
     * Get the characters of the given cast by MAL ID.
     *
     * @param Collection $cast
     *
     * @return Collection
     */
    private function characters(Collection $cast): Collection
    {
        $names = $cast->pluck('character.name', 'character.id');
        $characters = Character::withoutGlobalScopes()
            ->whereIn('mal_id', $names->keys()->all())
            ->get()
            ->keyBy('mal_id');

        $names->except($characters->keys()->all())
            ->each(function (string $name, int|string $malID) use ($characters) {
                $character = Character::create([
                    'mal_id' => $malID,
                    'name' => $name,
                    'ja' => [
                        'name' => $name,
                    ]
                ]);

                $characters->put($malID, $character);

                event(new BareBonesCharacterAdded($character));
            });

        return $characters;
    }

    /**
     * Get the people of the given credits by MAL ID.
     *
     * @param Collection $credits
     *
     * @return Collection
     */
    private function people(Collection $credits): Collection
    {
        $names = $credits->pluck('name', 'id');
        $people = Person::withoutGlobalScopes()
            ->whereIn('mal_id', $names->keys()->all())
            ->get()
            ->keyBy('mal_id');

        $names->except($people->keys()->all())
            ->each(function (string $name, int|string $malID) use ($people) {
                // MAL lists people as "Last, First".
                $nameParts = array_map('trim', explode(', ', $name, 2));

                $person = Person::create([
                    'mal_id' => $malID,
                    'first_name' => $nameParts[1] ?? ($nameParts[0] ?: null),
                    'last_name' => isset($nameParts[1]) ? ($nameParts[0] ?: null) : null,
                ]);

                $people->put($malID, $person);

                event(new BareBonesPersonAdded($person));
            });

        return $people;
    }

    /**
     * Get the Kurozora name of a MAL cast role.
     *
     * @param string $role
     *
     * @return string
     */
    private function castRoleName(string $role): string
    {
        return match ($role) {
            'Main' => 'Protagonist',
            '', 'Supporting' => 'Supporting Character',
            default => $role
        };
    }

    /**
     * Get the staff role names in a MAL role list.
     *
     * @param string $roles
     *
     * @return string[]
     */
    private function staffRoleNames(string $roles): array
    {
        return collect(explode(', ', $roles))
            ->map(fn (string $role) => trim($role))
            ->filter()
            ->values()
            ->all();
    }
}
