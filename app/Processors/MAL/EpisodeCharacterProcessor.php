<?php

namespace App\Processors\MAL;

use App\Events\BareBonesCharacterAdded;
use App\Events\BareBonesPersonAdded;
use App\Models\Anime;
use App\Models\CastRole;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Language;
use App\Models\MediaCast;
use App\Models\MediaStaff;
use App\Models\Person;
use App\Models\Season;
use App\Models\StaffRole;
use App\Spiders\MAL\Models\EpisodeCharacterItem;
use Illuminate\Support\Collection;
use RoachPHP\ItemPipeline\ItemInterface;
use RoachPHP\ItemPipeline\Processors\CustomItemProcessor;

final class EpisodeCharacterProcessor extends CustomItemProcessor
{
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

        $this->addCast($episode, $cast, $logPrefix);
        $this->addStaff($episode, $staff);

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
     * @param Episode    $episode
     * @param Collection $cast
     * @param string     $logPrefix
     *
     * @return void
     */
    private function addCast(Episode $episode, Collection $cast, string $logPrefix): void
    {
        if ($cast->isEmpty()) {
            return;
        }

        $characters = $this->characters($cast);
        $actors = $cast->pluck('actors')->collapse();
        $people = $this->people($actors);
        $languageNames = $actors->pluck('language')
            ->map(fn (string $language) => $this->languageName($language))
            ->unique();
        $languages = Language::whereIn('name', $languageNames->all())
            ->get()
            ->keyBy('name');
        $missingLanguages = $languageNames->diff($languages->keys());

        if ($missingLanguages->isNotEmpty()) {
            logger()->channel('stderr')->error('🛠 ' . $logPrefix . ' Unmapped cast languages: ' . $missingLanguages->implode(', '));
        }

        $castRoles = $cast->map(fn (array $entry) => $this->castRoleName($entry['cast_role']))
            ->unique()
            ->mapWithKeys(fn (string $name) => [$name => CastRole::firstOrCreate(['name' => $name], ['description' => ''])]);
        $morphClass = $episode->getMorphClass();

        $cast->each(function (array $entry) use ($episode, $characters, $people, $languages, $castRoles, $morphClass) {
            $character = $characters->get($entry['character']['id']);

            if (empty($character)) {
                return;
            }

            $performances = collect($entry['actors'])
                ->map(function (array $actor) use ($character, $people, $languages) {
                    $person = $people->get($actor['id']);
                    $language = $languages->get($this->languageName($actor['language']));

                    if (empty($person) || empty($language)) {
                        return null;
                    }

                    return [
                        'character_id' => $character->id,
                        'person_id' => $person->id,
                        'language_id' => $language->id,
                    ];
                })
                ->filter();

            if ($performances->isEmpty()) {
                $performances->push([
                    'character_id' => $character->id,
                    'person_id' => null,
                    'language_id' => null,
                ]);
            }

            $castRole = $castRoles->get($this->castRoleName($entry['cast_role']));

            $performances->each(function (array $performance) use ($episode, $castRole, $morphClass) {
                $casting = Casting::firstOrCreate($performance);

                MediaCast::withTrashed()->firstOrCreate([
                    'model_type' => $morphClass,
                    'model_id' => $episode->id,
                    'casting_id' => $casting->id,
                    'cast_role_id' => $castRole->id,
                ]);
            });
        });
    }

    /**
     * Link the staff MAL lists to the episode.
     *
     * @param Episode    $episode
     * @param Collection $staff
     *
     * @return void
     */
    private function addStaff(Episode $episode, Collection $staff): void
    {
        if ($staff->isEmpty()) {
            return;
        }

        $people = $this->people($staff);
        $staffRoles = $staff->flatMap(fn (array $member) => $this->staffRoleNames($member['role']))
            ->unique()
            ->mapWithKeys(fn (string $name) => [$name => StaffRole::firstOrCreate(['name' => $name], ['description' => ''])]);
        $morphClass = $episode->getMorphClass();

        $staff->each(function (array $member) use ($episode, $people, $staffRoles, $morphClass) {
            $person = $people->get($member['id']);

            if (empty($person)) {
                return;
            }

            foreach ($this->staffRoleNames($member['role']) as $roleName) {
                MediaStaff::firstOrCreate([
                    'model_type' => $morphClass,
                    'model_id' => $episode->id,
                    'person_id' => $person->id,
                    'staff_role_id' => $staffRoles->get($roleName)->id,
                ]);
            }
        });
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
     * Get the Kurozora name of a MAL language.
     *
     * @param string $language
     *
     * @return string
     */
    private function languageName(string $language): string
    {
        return match ($language) {
            'Portuguese (BR)' => 'Portuguese',
            default => $language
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
