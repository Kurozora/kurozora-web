<?php

namespace App\Services;

use App\Enums\SeasonOfYear;
use App\Jobs\RunCatalogImport;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatalogImportService
{
    /**
     * The most imports an editor can start in an hour.
     *
     * @var int
     */
    const int EDITOR_IMPORTS_PER_HOUR = 20;

    /**
     * The most IDs one import takes.
     *
     * @var int
     */
    const int ID_LIMIT = 50;

    /**
     * The imports staff can start.
     *
     * @return array The imports keyed by import.
     */
    public function imports(): array
    {
        $ids = fn (string $name, string $placeholder) => ['key' => 'ids', 'name' => $name, 'kind' => 'text', 'placeholder' => $placeholder, 'choices' => null];
        $number = fn (string $key, string $name) => ['key' => $key, 'name' => $name, 'kind' => 'number', 'placeholder' => null, 'choices' => null];
        $toggle = fn (string $key, string $name) => ['key' => $key, 'name' => $name, 'kind' => 'toggle', 'placeholder' => null, 'choices' => null];
        $listPages = [$number('pages', __('Pages')), $number('skip', __('Pages to Skip')), $toggle('force', __('Update Titles on Kurozora'))];

        return [
            'anime' => [
                'name' => __('Anime from MyAnimeList'),
                'detail' => __('Adds the anime, or updates them when they’re already on Kurozora.'),
                'gate' => 'edit-catalog',
                'inputs' => [$ids(__('MAL IDs'), __('MAL IDs, separated by commas'))],
            ],
            'manga' => [
                'name' => __('Manga from MyAnimeList'),
                'detail' => __('Adds the manga, or updates them when they’re already on Kurozora.'),
                'gate' => 'edit-catalog',
                'inputs' => [$ids(__('MAL IDs'), __('MAL IDs, separated by commas'))],
            ],
            'games' => [
                'name' => __('Games from IGDB'),
                'detail' => __('Adds the games, or updates them when they’re already on Kurozora.'),
                'gate' => 'edit-catalog',
                'inputs' => [$ids(__('IGDB Slugs'), __('IGDB slugs, separated by commas'))],
            ],
            'season' => [
                'name' => __('Anime of a Season'),
                'detail' => __('Adds the anime MyAnimeList lists for the seasons of the years.'),
                'gate' => 'run-imports',
                'inputs' => [
                    $number('from_year', __('From Year')),
                    $number('to_year', __('To Year')),
                    [
                        'key' => 'seasons',
                        'name' => __('Seasons'),
                        'kind' => 'choices',
                        'placeholder' => null,
                        'choices' => collect(SeasonOfYear::getInstances())->map(fn (SeasonOfYear $seasonOfYear) => ['value' => (string) $seasonOfYear->value, 'name' => $seasonOfYear->description])->values()->all(),
                    ],
                    $toggle('force', __('Update Anime on Kurozora')),
                ],
            ],
            'top_anime' => ['name' => __('Top Anime'), 'detail' => __('Adds the anime on MyAnimeList’s top list, 50 a page.'), 'gate' => 'run-imports', 'inputs' => $listPages],
            'upcoming_anime' => ['name' => __('Upcoming Anime'), 'detail' => __('Adds the anime on MyAnimeList’s upcoming list, 50 a page.'), 'gate' => 'run-imports', 'inputs' => $listPages],
            'top_manga' => ['name' => __('Top Manga'), 'detail' => __('Adds the manga on MyAnimeList’s top list, 50 a page.'), 'gate' => 'run-imports', 'inputs' => $listPages],
            'upcoming_manga' => ['name' => __('Upcoming Manga'), 'detail' => __('Adds the manga on MyAnimeList’s upcoming list, 50 a page.'), 'gate' => 'run-imports', 'inputs' => $listPages],
            'airing_anime' => ['name' => __('Airing Anime'), 'detail' => __('Updates every airing anime from MyAnimeList.'), 'gate' => 'run-imports', 'inputs' => []],
            'publishing_manga' => ['name' => __('Publishing Manga'), 'detail' => __('Updates every publishing manga from MyAnimeList.'), 'gate' => 'run-imports', 'inputs' => []],
            'season_days' => [
                'name' => __('Season and Air Day'),
                'detail' => __('Works out the season and air day of the year’s anime, manga, and games from their dates.'),
                'gate' => 'run-imports',
                'inputs' => [$number('year', __('Year'))],
            ],
        ];
    }

    /**
     * The values each input of an import starts with.
     *
     * @return array
     */
    public function startingValues(): array
    {
        return [
            'ids' => '',
            'from_year' => (string) now()->year,
            'to_year' => (string) now()->year,
            'year' => (string) now()->year,
            'seasons' => array_map('strval', SeasonOfYear::getValues()),
            'pages' => '1',
            'skip' => '0',
            'force' => false,
        ];
    }

    /**
     * The imports the user can start.
     *
     * @param User $user
     *
     * @return array
     */
    public function importsFor(User $user): array
    {
        return array_filter($this->imports(), fn (array $import) => $user->can($import['gate']));
    }

    /**
     * Start an import in the background.
     *
     * @param string $key
     * @param array  $values
     * @param User   $user
     *
     * @return void
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function start(string $key, array $values, User $user): void
    {
        $import = $this->imports()[$key] ?? null;

        if ($import === null || !$user->can($import['gate'])) {
            throw new AuthorizationException(__('You can’t do this.'));
        }

        [$command, $arguments] = $this->command($key, $values);
        $limiterKey = 'catalog-import:' . $user->id;

        if (!$user->can('run-imports')) {
            if (RateLimiter::tooManyAttempts($limiterKey, self::EDITOR_IMPORTS_PER_HOUR)) {
                throw ValidationException::withMessages(['import' => __('You started a lot of imports this hour. Try again in :x minutes.', ['x' => (int) ceil(RateLimiter::availableIn($limiterKey) / 60)])]);
            }

            RateLimiter::hit($limiterKey, 3600);
        }

        RunCatalogImport::dispatch($command, $arguments, $user->id);
    }

    /**
     * The command an import runs with its arguments.
     *
     * @param string $key
     * @param array  $values
     *
     * @return array
     * @throws ValidationException
     */
    private function command(string $key, array $values): array
    {
        $year = ['bail', 'required', 'integer', 'min:1900', 'max:' . (now()->year + 5)];
        $listPages = ['pages' => ['bail', 'required', 'integer', 'min:1', 'max:20'], 'skip' => ['bail', 'required', 'integer', 'min:0', 'max:1000'], 'force' => ['boolean']];
        $ids = $this->ids($values['ids'] ?? '');
        $values['id_list'] = $ids;
        $rules = match ($key) {
            'anime', 'manga' => ['id_list' => ['bail', 'required', 'array', 'max:' . self::ID_LIMIT], 'id_list.*' => ['integer', 'min:1', 'max:2147483647']],
            'games' => ['id_list' => ['bail', 'required', 'array', 'max:' . self::ID_LIMIT], 'id_list.*' => ['regex:/^[a-z0-9-]+$/', 'max:255']],
            'season' => ['from_year' => $year, 'to_year' => [...$year, 'gte:from_year'], 'seasons' => ['bail', 'required', 'array'], 'seasons.*' => [Rule::in(array_map('strval', SeasonOfYear::getValues()))], 'force' => ['boolean']],
            'top_anime', 'upcoming_anime', 'top_manga', 'upcoming_manga' => $listPages,
            'season_days' => ['year' => $year],
            default => [],
        };

        Validator::make($values, $rules, [
            'id_list.required' => __('Add at least one.'),
            'id_list.max' => __('Add at most :x at a time.', ['x' => self::ID_LIMIT]),
            'id_list.*.integer' => __('MAL IDs are numbers.'),
            'id_list.*.regex' => __('IGDB slugs have only lowercase letters, numbers, and dashes.'),
        ], [
            'from_year' => __('From Year'),
            'to_year' => __('To Year'),
        ])->validate();

        $force = (bool) ($values['force'] ?? false);

        return match ($key) {
            'anime' => ['scrape:mal_anime', ['malID' => implode(',', $ids)]],
            'manga' => ['scrape:mal_manga', ['malID' => implode(',', $ids)]],
            'games' => ['scrape:igdb_games', ['slugs' => $ids]],
            'season' => ['scrape:mal_anime_season', [
                'years' => $values['from_year'] === $values['to_year'] ? (string) $values['from_year'] : $values['from_year'] . '-' . $values['to_year'],
                'seasons' => collect($values['seasons'])->map(fn (string $value) => strtolower(SeasonOfYear::getDescription((int) $value)))->implode(','),
                '--force' => $force,
            ]],
            'top_anime' => ['scrape:mal_top_anime', ['pages' => (int) $values['pages'], 'skip' => (int) $values['skip'], '--force' => $force]],
            'upcoming_anime' => ['scrape:mal_upcoming_anime', ['pages' => (int) $values['pages'], 'skip' => (int) $values['skip'], '--force' => $force]],
            'top_manga' => ['scrape:mal_top_manga', ['pages' => (int) $values['pages'], 'skip' => (int) $values['skip'], '--force' => $force]],
            'upcoming_manga' => ['scrape:mal_upcoming_manga', ['pages' => (int) $values['pages'], 'skip' => (int) $values['skip'], '--force' => $force]],
            'airing_anime' => ['fix:anime_details', []],
            'publishing_manga' => ['fix:manga_details', []],
            default => ['fix:media_season', ['year' => (string) $values['year']]],
        };
    }

    /**
     * The IDs or slugs in a list typed by hand.
     *
     * @param mixed $text
     *
     * @return array
     */
    private function ids(mixed $text): array
    {
        return collect(preg_split('/[\s,]+/', is_string($text) ? $text : ''))
            ->map(fn (string $id) => trim($id))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
