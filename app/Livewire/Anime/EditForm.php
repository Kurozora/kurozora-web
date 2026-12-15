<?php

namespace App\Livewire\Anime;

use App\Enums\ContributionFieldLocation;
use App\Enums\ContributionStatus;
use App\Enums\DayOfWeek;
use App\Enums\SeasonOfYear;
use App\Exceptions\ContributionConflictException;
use App\Models\Anime;
use App\Models\Country;
use App\Models\Language;
use App\Models\MediaType;
use App\Models\Source;
use App\Models\Status;
use App\Models\TvRating;
use App\Services\ContributionService;
use App\Support\ContributionFormatter;
use Astrotomic\Translatable\Locales;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EditForm extends Component
{
    /**
     * The column fields in each section of the form.
     *
     * @var array
     */
    const array SECTIONS = [
        'general' => ['original_title', 'synonym_titles', 'media_type_id', 'source_id', 'status_id', 'country_id', 'tv_rating_id', 'episode_count', 'duration', 'is_nsfw'],
        'schedule' => ['started_at', 'ended_at', 'air_day', 'air_time', 'air_season'],
        'links' => ['slug', 'video_url', 'external_urls'],
        'services' => ['mal_id', 'anidb_id', 'anilist_id', 'animeplanet_id', 'animeplanet_slug', 'anisearch_id', 'filler_id', 'imdb_id', 'kitsu_id', 'livechart_id', 'notify_id', 'syoboi_id', 'trakt_id', 'tvdb_id'],
    ];

    /**
     * The fields edited as a list of items.
     *
     * @var string[]
     */
    const array LIST_FIELDS = ['synonym_titles', 'external_urls'];

    /**
     * The fields filled in from the first aired date.
     *
     * @var string[]
     */
    const array DATE_DERIVED_FIELDS = ['air_season', 'air_day'];

    /**
     * The address each ID on another service follows in a link.
     *
     * @var array
     */
    const array SERVICE_LINKS = [
        'mal_id' => 'myanimelist.net/anime/',
        'anidb_id' => 'anidb.net/anime/',
        'anilist_id' => 'anilist.co/anime/',
        'animeplanet_slug' => 'anime-planet.com/anime/',
        'anisearch_id' => 'anisearch.com/anime/',
        'filler_id' => 'animefillerlist.com/shows/',
        'imdb_id' => 'imdb.com/title/',
        'kitsu_id' => 'kitsu.io/anime/',
        'livechart_id' => 'livechart.me/anime/',
        'notify_id' => 'notify.moe/anime/',
        'syoboi_id' => 'cal.syoboi.jp/tid/',
        'trakt_id' => 'trakt.tv/shows/',
        'tvdb_id' => 'thetvdb.com/series/',
    ];

    /**
     * The names of websites links often point to.
     *
     * @var array
     */
    const array LINK_NAMES = [
        'anidb.net' => 'AniDB',
        'animenewsnetwork.com' => 'Anime News Network',
        'bsky.app' => 'Bluesky',
        'crunchyroll.com' => 'Crunchyroll',
        'facebook.com' => 'Facebook',
        'instagram.com' => 'Instagram',
        'myanimelist.net' => 'MyAnimeList',
        'netflix.com' => 'Netflix',
        'tiktok.com' => 'TikTok',
        'twitter.com' => 'X',
        'wikipedia.org' => 'Wikipedia',
        'x.com' => 'X',
        'youtube.com' => 'YouTube',
    ];

    /**
     * The anime being edited.
     *
     * @var Anime $anime
     */
    #[Locked]
    public Anime $anime;

    /**
     * The values in the form.
     *
     * @var array $values
     */
    public array $values = [];

    /**
     * The values the form was opened with, as the anime stores them.
     *
     * @var array $seenValues
     */
    #[Locked]
    public array $seenValues = [];

    /**
     * The section shown on wide screens.
     *
     * @var string $section
     */
    public string $section = 'general';

    /**
     * The language whose title and description are shown.
     *
     * @var string $locale
     */
    public string $locale = 'en';

    /**
     * The alternative title being added.
     *
     * @var string $newSynonym
     */
    public string $newSynonym = '';

    /**
     * The link being added.
     *
     * @var string $newLink
     */
    public string $newLink = '';

    /**
     * What the changes are about.
     *
     * @var string $note
     */
    public string $note = '';

    /**
     * Where the new values come from.
     *
     * @var string $sourceURL
     */
    public string $sourceURL = '';

    /**
     * Whether the changes are being reviewed before they're submitted.
     *
     * @var bool $isReviewing
     */
    public bool $isReviewing = false;

    /**
     * Whether the IDs on other services are shown on narrow screens.
     *
     * @var bool $isServicesExpanded
     */
    public bool $isServicesExpanded = false;

    /**
     * Prepare the component.
     *
     * @param Anime $anime
     *
     * @return void
     */
    public function mount(Anime $anime): void
    {
        $this->anime = $anime->load('translations');
        $seenValues = [];

        foreach (Anime::contributionFields() as $field) {
            if ($field->location === ContributionFieldLocation::Column) {
                $seenValues[$field->key] = $anime->contributionValue($field->key);
            }
        }

        $locales = $anime->translations->pluck('locale')
            ->push('en')
            ->unique()
            ->sortBy(fn (string $locale) => $locale === 'en' ? '' : ($this->languages[$locale] ?? $locale));

        foreach ($locales as $locale) {
            $seenValues['translations'][$locale] = $this->translationValues($locale);
        }

        $this->seenValues = $seenValues;

        foreach ($this->keys() as $key) {
            data_set($this->values, $key, $this->formValue($key, data_get($seenValues, $key)));
        }
    }

    /**
     * Show a title and description in another language.
     *
     * @param string $locale
     *
     * @return void
     */
    public function addLanguage(string $locale): void
    {
        if (!app(Locales::class)->has($locale) || array_key_exists($locale, $this->seenValues['translations'] ?? [])) {
            return;
        }

        $this->seenValues['translations'][$locale] = $this->translationValues($locale);

        foreach ($this->seenValues['translations'][$locale] as $attribute => $value) {
            $this->values['translations'][$locale][$attribute] = $this->formValue('translations.' . $locale . '.' . $attribute, $value);
        }

        $this->locale = $locale;
        $this->section = 'general';
    }

    /**
     * Stop adding a title and description in a language the anime doesn't have yet.
     *
     * @param string $locale
     *
     * @return void
     */
    public function removeLanguage(string $locale): void
    {
        if (!in_array($locale, $this->addedLocales, true)) {
            return;
        }

        unset($this->seenValues['translations'][$locale], $this->values['translations'][$locale]);

        foreach (['title', 'tagline', 'synopsis'] as $attribute) {
            $this->resetErrorBag('values.translations.' . $locale . '.' . $attribute);
        }

        if ($this->locale === $locale) {
            $this->locale = 'en';
        }
    }

    /**
     * Check a field once it's changed, and fill in the fields that follow from it.
     *
     * @param mixed  $value
     * @param string $key
     *
     * @return void
     */
    public function updatedValues(mixed $value, string $key): void
    {
        if ($key === 'started_at') {
            $this->fillFromFirstAiredDate();
        }

        $this->resetErrorBag('values.' . $key);
        $changedValues = $this->changedValues();

        if (!array_key_exists($key, $changedValues)) {
            return;
        }

        try {
            app(ContributionService::class)->validateValues($this->anime, array_map(fn (array $value) => $value[1], $changedValues));
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $errorKey => $messages) {
                if ($errorKey === $key || str_starts_with($errorKey, $key . '.')) {
                    $this->addError('values.' . $errorKey, $messages[0]);
                }
            }
        }
    }

    /**
     * Put a field back to the value the form was opened with.
     *
     * @param string $key
     *
     * @return void
     */
    public function undo(string $key): void
    {
        if (!in_array($key, $this->keys(), true)) {
            return;
        }

        $keys = $key === 'started_at' ? [$key, ...self::DATE_DERIVED_FIELDS] : [$key];

        foreach ($keys as $undoneKey) {
            data_set($this->values, $undoneKey, $this->formValue($undoneKey, data_get($this->seenValues, $undoneKey)));
            $this->resetErrorBag('values.' . $undoneKey);
        }

        if (empty($this->changedValues())) {
            $this->isReviewing = false;
        }
    }

    /**
     * Put every field back to the value the form was opened with.
     *
     * @return void
     */
    public function discard(): void
    {
        foreach ($this->keys() as $key) {
            data_set($this->values, $key, $this->formValue($key, data_get($this->seenValues, $key)));
        }

        $this->resetErrorBag();
        $this->isReviewing = false;
    }

    /**
     * Add the alternative title being typed.
     *
     * @return void
     */
    public function addSynonym(): void
    {
        $synonym = trim($this->newSynonym);

        if ($synonym !== '' && !in_array($synonym, $this->values['synonym_titles'], true)) {
            $this->values['synonym_titles'][] = $synonym;
        }

        $this->newSynonym = '';
    }

    /**
     * Remove an alternative title.
     *
     * @param int $index
     *
     * @return void
     */
    public function removeSynonym(int $index): void
    {
        unset($this->values['synonym_titles'][$index]);
        $this->values['synonym_titles'] = array_values($this->values['synonym_titles']);
    }

    /**
     * Add the link being typed.
     *
     * @return void
     * @throws ValidationException
     */
    public function addLink(): void
    {
        $link = trim($this->newLink);

        Validator::make(['newLink' => $link], [
            'newLink' => ['required', 'url:http,https', 'max:2048'],
        ], [], ['newLink' => __('link')])->validate();

        if (!in_array($link, $this->values['external_urls'], true)) {
            $this->values['external_urls'][] = $link;
        }

        $this->newLink = '';
    }

    /**
     * Remove a link.
     *
     * @param int $index
     *
     * @return void
     */
    public function removeLink(int $index): void
    {
        unset($this->values['external_urls'][$index]);
        $this->values['external_urls'] = array_values($this->values['external_urls']);
    }

    /**
     * Check the changes and show them for review.
     *
     * @param ContributionService $contributionService
     *
     * @return void
     * @throws ValidationException
     */
    public function review(ContributionService $contributionService): void
    {
        abort_unless(auth()->user()?->can('contribute'), 403);

        $this->resetErrorBag();
        $changedValues = $this->changedValues();

        if (empty($changedValues)) {
            return;
        }

        try {
            $contributionService->validateValues($this->anime, array_map(fn (array $value) => $value[1], $changedValues));
        } catch (ValidationException $exception) {
            $this->showErrors($exception);
        }

        $this->isReviewing = true;
    }

    /**
     * Save the changes.
     *
     * @param ContributionService $contributionService
     *
     * @return void
     * @throws ValidationException
     */
    public function save(ContributionService $contributionService): void
    {
        $user = auth()->user();
        abort_unless($user?->can('contribute'), 403);

        $this->resetErrorBag();

        Validator::make(['note' => $this->note, 'sourceURL' => $this->sourceURL], [
            'note' => ['nullable', 'string', 'max:1000'],
            'sourceURL' => [$this->isSourceRequired ? 'required' : 'nullable', 'url:http,https', 'max:2048'],
        ], [
            'sourceURL.required' => __('Add a source for changes to titles, dates, and details. Descriptions and taglines can go without one.'),
        ], ['sourceURL' => __('source')])->validate();

        try {
            $contribution = $contributionService->submit($this->anime, $this->changedValues(), $user, trim($this->note) ?: null, trim($this->sourceURL) ?: null);
        } catch (ValidationException $exception) {
            if (array_key_exists('sourceURL', $exception->errors())) {
                throw $exception;
            }

            $this->isReviewing = false;
            $this->showErrors($exception);
        } catch (ContributionConflictException $exception) {
            $this->isReviewing = false;

            foreach ($exception->currentValues as $key => $currentValue) {
                data_set($this->seenValues, $key, $currentValue);
                $this->addError('values.' . $key, __('Someone changed this to “:x” while you were editing. Review again to use your value instead.', [
                    'x' => ContributionFormatter::describe($this->anime, $key, $currentValue) ?? __('None'),
                ]));
            }

            $this->section = $this->sectionOf(array_key_first($exception->currentValues));

            return;
        } catch (AuthorizationException|HttpException $exception) {
            $this->addError('submission', $exception->getMessage());
            return;
        }

        if ($contribution === null) {
            $this->isReviewing = false;
            return;
        }

        session()->flash('success', match ($contribution->status->value) {
            ContributionStatus::Applied => __('Your changes were saved.'),
            ContributionStatus::Pending => __('Your changes were sent for review.'),
            default => __('Some of your changes are live, and the rest were sent for review.'),
        });

        $this->redirectRoute('anime.details', $this->anime->refresh(), navigate: true);
    }

    /**
     * What happens to the reviewed changes once submitted.
     *
     * @return string
     */
    #[Computed]
    public function submissionNote(): string
    {
        $liveCount = count(array_filter(array_column($this->reviewChanges, 'goesLive')));

        return match (true) {
            $liveCount === count($this->reviewChanges) => __('Your changes go live as soon as you submit.'),
            $liveCount === 0 => __('Your changes go live once staff review them.'),
            default => __('Changes marked Needs Review go live once staff review them, and the rest as soon as you submit.'),
        };
    }

    /**
     * The keys of the fields that differ from the values the form was opened with.
     *
     * @return string[]
     */
    #[Computed]
    public function changedKeys(): array
    {
        return array_keys($this->changedValues());
    }

    /**
     * The number of changes and whether there's an error in each section.
     *
     * @return array
     */
    #[Computed]
    public function sectionStates(): array
    {
        $states = array_fill_keys(array_keys(self::SECTIONS), ['changes' => 0, 'hasError' => false]);

        foreach ($this->changedKeys as $key) {
            $states[$this->sectionOf($key)]['changes']++;
        }

        foreach (array_keys($this->getErrorBag()->messages()) as $errorKey) {
            if (str_starts_with($errorKey, 'values.')) {
                $states[$this->sectionOf(preg_replace('/\.\d+$/', '', substr($errorKey, 7)))]['hasError'] = true;
            }
        }

        return $states;
    }

    /**
     * Each change with its old and new value as people read them.
     *
     * @return array
     */
    #[Computed]
    public function reviewChanges(): array
    {
        $changedValues = $this->changedValues();
        $formatter = ContributionFormatter::forFields($this->anime, array_map(
            fn (array $value) => array_values(array_filter($value, fn (mixed $item) => $item !== null)),
            $changedValues,
        ));

        $user = auth()->user();
        $contributionService = app(ContributionService::class);
        $contributorLocks = $contributionService->contributorLocks($this->anime);

        return collect($changedValues)
            ->map(fn (array $value, string $key) => [
                'key' => $key,
                'label' => $formatter->fieldLabel($key),
                'textDiff' => $formatter->fieldTextDiff($key, $value[0], $value[1]),
                'oldValue' => $formatter->fieldValue($key, $value[0]),
                'newValue' => $formatter->fieldValue($key, $value[1]),
                'goesLive' => $user !== null && $contributionService->goesLive($key, Anime::contributionField($key)->riskFor($value[0], $value[1]), $user, $contributorLocks),
                'risk' => Anime::contributionField($key)->riskFor($value[0], $value[1]),
            ])
            ->values()
            ->all();
    }

    /**
     * Whether the changes waiting for review need a source.
     *
     * @return bool
     */
    #[Computed]
    public function isSourceRequired(): bool
    {
        $contributionService = app(ContributionService::class);

        return collect($this->reviewChanges)->contains(fn (array $change) => !$change['goesLive'] && $contributionService->needsSource($change['risk']));
    }

    /**
     * The keys of the fields whose changes wait for review, when some of the person's changes go live.
     *
     * @return string[]
     */
    #[Computed]
    public function waitingKeys(): array
    {
        $user = auth()->user();

        if ($user === null || $user->can('edit-catalog')) {
            return [];
        }

        $contributionService = app(ContributionService::class);
        $contributorLocks = $contributionService->contributorLocks($this->anime);
        $keys = $this->keys();
        $waitingKeys = array_values(array_filter($keys, fn (string $key) => !$contributionService->goesLive($key, Anime::contributionField($key)->risk, $user, $contributorLocks)));

        return count($waitingKeys) === count($keys) ? [] : $waitingKeys;
    }

    /**
     * The languages with changes.
     *
     * @return string[]
     */
    #[Computed]
    public function changedLocales(): array
    {
        return collect($this->changedKeys)
            ->filter(fn (string $key) => str_starts_with($key, 'translations.'))
            ->map(fn (string $key) => explode('.', $key)[1])
            ->unique()
            ->values()
            ->all();
    }

    /**
     * The names of the changed fields.
     *
     * @return array
     */
    #[Computed]
    public function changedNames(): array
    {
        return array_values(array_unique(array_map(
            fn (string $key) => $this->fields[preg_replace('/^translations\.[^.]+\./', 'translations.*.', $key)]->name,
            $this->changedKeys,
        )));
    }

    /**
     * The names of the sections.
     *
     * @return array
     */
    #[Computed]
    public function sectionNames(): array
    {
        return [
            'general' => __('General'),
            'schedule' => __('Schedule'),
            'links' => __('Links'),
            'services' => __('Other Services'),
        ];
    }

    /**
     * The languages added in the form that the anime doesn't have yet.
     *
     * @return string[]
     */
    #[Computed]
    public function addedLocales(): array
    {
        $savedLocales = $this->anime->loadMissing('translations')->translations->pluck('locale')->all();

        return array_values(array_filter(
            array_keys($this->seenValues['translations'] ?? []),
            fn (string $locale) => $locale !== 'en' && !in_array($locale, $savedLocales, true),
        ));
    }

    /**
     * An example of the value each field expects.
     *
     * @return array
     */
    #[Computed]
    public function placeholders(): array
    {
        $slug = Str::slug((string) $this->anime->original_title) ?: 'shingeki-no-kyojin';
        $placeholders = [
            'original_title' => __('Romanized, like :x', ['x' => 'Shingeki no Kyojin']),
            'episode_count' => '12',
            'duration' => '1440',
            'slug' => $slug,
            'video_url' => 'https://www.youtube.com/watch?v=',
            'animeplanet_slug' => $slug,
            'filler_id' => $slug,
            'imdb_id' => 'tt1234567',
            'notify_id' => 'Ab1Cd2Ef3',
        ];

        foreach (self::SECTIONS['services'] as $key) {
            if (in_array($key, $this->numericKeys, true)) {
                $placeholders[$key] = '12345';
            }
        }

        foreach (array_keys($this->values['translations'] ?? []) as $locale) {
            $language = $this->languages[$locale] ?? $locale;
            $placeholders['translations.' . $locale . '.title'] = __('Title in :x', ['x' => $language]);
            $placeholders['translations.' . $locale . '.tagline'] = __('Tagline in :x', ['x' => $language]);
            $placeholders['translations.' . $locale . '.synopsis'] = __('Synopsis in :x', ['x' => $language]);
        }

        return $placeholders;
    }

    /**
     * The keys of the fields that take whole numbers.
     *
     * @return string[]
     */
    #[Computed]
    public function numericKeys(): array
    {
        return collect(array_merge(...array_values(self::SECTIONS)))
            ->filter(fn (string $key) => in_array('integer', Anime::contributionField($key)->validationRules($this->anime, $key)[$key], true))
            ->values()
            ->all();
    }

    /**
     * The choices of each field picked from a list.
     *
     * @return array
     */
    #[Computed]
    public function options(): array
    {
        return [
            'media_type_id' => MediaType::where('type', '=', 'anime')->orderBy('name')->pluck('name', 'id')->all(),
            'source_id' => Source::orderBy('name')->pluck('name', 'id')->all(),
            'status_id' => Status::where('type', '=', 'anime')->orderBy('id')->pluck('name', 'id')->all(),
            'tv_rating_id' => TvRating::withoutGlobalScopes()
                ->orderBy('id')
                ->get(['id', 'name', 'description'])
                ->mapWithKeys(fn (TvRating $tvRating) => [$tvRating->id => $tvRating->name . ' · ' . $tvRating->description])
                ->all(),
            'country_id' => Country::orderBy('name')->pluck('name', 'code')->all(),
            'air_day' => DayOfWeek::asSelectArray(),
            'air_season' => SeasonOfYear::asSelectArray(),
        ];
    }

    /**
     * The names of languages keyed by code.
     *
     * @return array
     */
    #[Computed]
    public function languages(): array
    {
        $locales = app(Locales::class);

        return Language::orderBy('name')
            ->pluck('name', 'code')
            ->filter(fn (string $name, string $code) => $locales->has($code))
            ->all();
    }

    /**
     * The registered fields keyed by field key.
     *
     * @return array
     */
    #[Computed]
    public function fields(): array
    {
        return collect(Anime::contributionFields())
            ->keyBy('key')
            ->all();
    }

    /**
     * The name of each link's website.
     *
     * @return array
     */
    #[Computed]
    public function linkNames(): array
    {
        return array_map(function (string $link) {
            $host = preg_replace('/^www\./', '', (string) parse_url($link, PHP_URL_HOST));

            foreach (self::LINK_NAMES as $domain => $name) {
                if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                    return $name;
                }
            }

            return __('Website');
        }, $this->values['external_urls']);
    }

    /**
     * The changed fields with the value they had and the value they're getting.
     *
     * @return array
     */
    private function changedValues(): array
    {
        $contributionService = app(ContributionService::class);
        $changedValues = [];

        foreach ($this->keys() as $key) {
            $field = Anime::contributionField($key);
            $seenValue = $this->blankToNull($field->normalize(data_get($this->seenValues, $key)));
            $newValue = $this->blankToNull($field->normalize($this->submittedValue($key, data_get($this->values, $key))));

            if (!$contributionService->isSameValue($seenValue, $newValue)) {
                $changedValues[$key] = [$seenValue, $newValue];
            }
        }

        return $changedValues;
    }

    /**
     * Show validation errors on the fields and the section of the first one.
     *
     * @param ValidationException $exception
     *
     * @return void
     * @throws ValidationException
     */
    private function showErrors(ValidationException $exception): void
    {
        $errors = collect($exception->errors())
            ->mapWithKeys(fn (array $messages, string $key) => ['values.' . $key => $messages])
            ->all();

        $this->section = $this->sectionOf(preg_replace('/\.\d+$/', '', array_key_first($exception->errors())));

        throw ValidationException::withMessages($errors);
    }

    /**
     * The section a field is in.
     *
     * @param string $key
     *
     * @return string
     */
    private function sectionOf(string $key): string
    {
        foreach (self::SECTIONS as $section => $keys) {
            if (in_array($key, $keys, true)) {
                return $section;
            }
        }

        return 'general';
    }

    /**
     * Fill in the air season, and the air day when no episodes decide it, from the first aired date.
     *
     * @return void
     */
    private function fillFromFirstAiredDate(): void
    {
        $startedAt = (string) $this->values['started_at'];

        if ($startedAt === '') {
            $this->values['air_season'] = '';
            return;
        }

        $date = Carbon::hasFormat($startedAt, 'Y-m-d') ? Carbon::createFromFormat('!Y-m-d', $startedAt) : null;

        if ($date?->format('Y-m-d') !== $startedAt) {
            return;
        }

        $this->values['air_season'] = season_of_year($date)->value;

        if ($this->anime->generateAirDay() === null) {
            $this->values['air_day'] = $date->dayOfWeek;
        }
    }

    /**
     * The keys of every field in the form.
     *
     * @return string[]
     */
    private function keys(): array
    {
        $keys = array_merge(...array_values(self::SECTIONS));

        foreach (array_keys($this->seenValues['translations'] ?? []) as $locale) {
            foreach (['title', 'tagline', 'synopsis'] as $attribute) {
                $keys[] = 'translations.' . $locale . '.' . $attribute;
            }
        }

        return $keys;
    }

    /**
     * The translated values of the anime in the language.
     *
     * @param string $locale
     *
     * @return array
     */
    private function translationValues(string $locale): array
    {
        $values = [];

        foreach (['title', 'tagline', 'synopsis'] as $attribute) {
            $values[$attribute] = $this->anime->contributionValue('translations.' . $locale . '.' . $attribute);
        }

        return $values;
    }

    /**
     * A stored value as the form shows it.
     *
     * @param string $key
     * @param mixed  $value
     *
     * @return mixed
     */
    private function formValue(string $key, mixed $value): mixed
    {
        return match (true) {
            in_array($key, self::LIST_FIELDS, true) => array_values((array) $value),
            $key === 'air_time' && is_string($value) => substr($value, 0, 5),
            $key === 'is_nsfw' => (bool) $value,
            $value === null => '',
            default => $value,
        };
    }

    /**
     * A form value as the anime stores it.
     *
     * @param string $key
     * @param mixed  $value
     *
     * @return mixed
     */
    private function submittedValue(string $key, mixed $value): mixed
    {
        if (in_array($key, self::LIST_FIELDS, true)) {
            return array_values(array_filter(array_map('trim', (array) $value), fn (string $item) => $item !== ''));
        }

        return $key === 'is_nsfw' ? (bool) $value : $value;
    }

    /**
     * The value, with an empty string or list counted as no value.
     *
     * @param mixed $value
     *
     * @return mixed
     */
    private function blankToNull(mixed $value): mixed
    {
        return $value === '' || $value === [] ? null : $value;
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.anime.edit-form');
    }
}
