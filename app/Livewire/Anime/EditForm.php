<?php

namespace App\Livewire\Anime;

use App\Embeds\YouTubeEmbed;
use App\Enums\ContributionFieldLocation;
use App\Enums\ContributionStatus;
use App\Enums\DayOfWeek;
use App\Enums\MediaCollection;
use App\Enums\SeasonOfYear;
use App\Enums\SongType;
use App\Enums\StudioType;
use App\Enums\VideoType;
use App\Exceptions\ContributionConflictException;
use App\Models\Anime;
use App\Models\Casting;
use App\Models\CastRole;
use App\Models\Character;
use App\Models\Country;
use App\Models\Language;
use App\Models\MediaCast;
use App\Models\MediaType;
use App\Models\Person;
use App\Models\Relation;
use App\Models\Song;
use App\Models\Source;
use App\Models\StaffRole;
use App\Models\Status;
use App\Models\Studio;
use App\Models\Tag;
use App\Models\TvRating;
use App\Services\ContributionService;
use App\Support\ContributionField;
use App\Support\ContributionFormatter;
use App\Support\EntryPresentation;
use Astrotomic\Translatable\Locales;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use App\Models\Media;
use App\Support\Media\ImageTransformingFileAdder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Js;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EditForm extends Component
{
    use WithFileUploads;

    /**
     * The column fields in each section of the form.
     *
     * @var array
     */
    const array SECTIONS = [
        'general' => ['original_title', 'synonym_titles', 'media_type_id', 'source_id', 'status_id', 'country_id', 'tv_rating_id', 'episode_count', 'duration', 'is_nsfw', 'genres', 'themes', 'tags', 'studios', 'producers', 'licensors', 'audio_languages', 'subtitle_languages'],
        'schedule' => ['started_at', 'ended_at', 'air_day', 'air_time', 'air_season'],
        'links' => ['slug', 'video_url', 'external_urls'],
        'services' => ['mal_id', 'anidb_id', 'anilist_id', 'animeplanet_id', 'animeplanet_slug', 'anisearch_id', 'filler_id', 'imdb_id', 'kitsu_id', 'livechart_id', 'notify_id', 'syoboi_id', 'trakt_id', 'tvdb_id'],
        'related' => ['relations'],
        'people' => ['cast', 'staff'],
        'songs' => ['songs'],
        'videos' => ['videos'],
        'images' => ['media.poster', 'media.banner', 'media.logo', 'media.poster_order', 'media.banner_order', 'media.logo_order'],
    ];

    /**
     * The image collections edited on the form.
     *
     * @var string[]
     */
    const array IMAGE_COLLECTIONS = [MediaCollection::Poster, MediaCollection::Banner, MediaCollection::Logo];

    /**
     * The fields holding images and their order.
     *
     * @var string[]
     */
    const array IMAGE_FIELDS = ['media.poster', 'media.banner', 'media.logo', 'media.poster_order', 'media.banner_order', 'media.logo_order'];

    /**
     * The most images uploaded to one collection at a time.
     *
     * @var int
     */
    const int UPLOAD_LIMIT = 5;

    /**
     * The fields edited one row at a time.
     *
     * @var string[]
     */
    const array ROW_FIELDS = ['relations', 'cast', 'staff', 'songs', 'videos'];

    /**
     * The rows shown per page of a row list.
     *
     * @var int
     */
    const int ROWS_PER_PAGE = 25;

    /**
     * The fields edited as a list of items.
     *
     * @var string[]
     */
    const array LIST_FIELDS = ['synonym_titles', 'external_urls'];

    /**
     * The fields edited as a list of related records.
     *
     * @var string[]
     */
    const array RELATION_FIELDS = ['genres', 'themes', 'tags', 'studios', 'producers', 'licensors', 'audio_languages', 'subtitle_languages'];

    /**
     * The relation lists in each card of the General section.
     *
     * @var array
     */
    const array RELATION_CARDS = [
        'genres' => ['genres', 'themes', 'tags'],
        'studios' => ['studios', 'producers', 'licensors'],
        'languages' => ['audio_languages', 'subtitle_languages'],
    ];

    /**
     * The most matches shown while searching a list.
     *
     * @var int
     */
    const int SEARCH_LIMIT = 8;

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
    #[Url(except: 'general')]
    public string $section = 'general';

    /**
     * Whether the changes were submitted and the draft is done.
     *
     * @var bool $isDraftFinished
     */
    private bool $isDraftFinished = false;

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
     * The text being searched for in each list of related records.
     *
     * @var array $searches
     */
    public array $searches = [];

    /**
     * The rows removed from and added to each row list by identity.
     *
     * @var array $rowChanges
     */
    #[Locked]
    public array $rowChanges = [];

    /**
     * The row being filled in for each row list.
     *
     * @var array $rowDrafts
     */
    public array $rowDrafts = [];

    /**
     * The names of the records picked for each row being filled in.
     *
     * @var array $rowDraftLabels
     */
    #[Locked]
    public array $rowDraftLabels = [];

    /**
     * The text being searched for in each searchable column of a row being filled in.
     *
     * @var array $rowSearches
     */
    public array $rowSearches = [];

    /**
     * The page of rows shown for each row list.
     *
     * @var array $rowPages
     */
    public array $rowPages = [];

    /**
     * The identity of the row being edited in place in each row list.
     *
     * @var array $editingRows
     */
    #[Locked]
    public array $editingRows = [];

    /**
     * The search matches worked out for this request by list and slot.
     *
     * @var array $rowMatchCache
     */
    private array $rowMatchCache = [];

    /**
     * The row list pages worked out for this request.
     *
     * @var array $rowPageCache
     */
    private array $rowPageCache = [];

    /**
     * The image being picked for each image collection.
     *
     * @var array $newImages
     */
    public array $newImages = [];

    /**
     * The images uploaded to each image collection.
     *
     * @var array $imageUploads
     */
    public array $imageUploads = [];

    /**
     * The images removed from each image collection by UUID.
     *
     * @var array $imageRemovals
     */
    #[Locked]
    public array $imageRemovals = [];

    /**
     * The new order of each image collection by UUID.
     *
     * @var array $imageOrders
     */
    #[Locked]
    public array $imageOrders = [];

    /**
     * Whether the details of an image are open.
     *
     * @var bool $isImageDetailsOpen
     */
    public bool $isImageDetailsOpen = false;

    /**
     * The changed properties of each image by collection and UUID.
     *
     * @var array $imageEdits
     */
    #[Locked]
    public array $imageEdits = [];

    /**
     * The collection and UUID of the image being edited in place.
     *
     * @var array $editingImage
     */
    #[Locked]
    public array $editingImage = [];

    /**
     * The properties of the image being edited in place.
     *
     * @var array $imageDraft
     */
    public array $imageDraft = [];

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
        $this->searches = array_fill_keys(self::RELATION_FIELDS, '');
        $seenValues = [];

        foreach (Anime::contributionFields() as $field) {
            if ($field->location !== ContributionFieldLocation::Translation && !$field->isRowList() && $field->mediaCollection() === null) {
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

        $this->restoreDraft();
    }

    /**
     * Keep the changes in the session so a reload doesn't lose them.
     *
     * @return void
     */
    public function dehydrate(): void
    {
        if ($this->isDraftFinished || (empty($this->changedKeys) && empty($this->imageUploads) && blank($this->note) && blank($this->sourceURL))) {
            session()->forget($this->draftKey());
            return;
        }

        session()->put($this->draftKey(), [
            'values' => $this->values,
            'seenValues' => $this->seenValues,
            'rowChanges' => $this->rowChanges,
            'imageRemovals' => $this->imageRemovals,
            'imageEdits' => $this->imageEdits,
            'imageOrders' => $this->imageOrders,
            'imageUploads' => array_map(fn (array $uploads) => array_map(fn (TemporaryUploadedFile $upload) => $upload->getFilename(), $uploads), $this->imageUploads),
            'note' => $this->note,
            'sourceURL' => $this->sourceURL,
            'locale' => $this->locale,
        ]);
    }

    /**
     * Put back the changes kept in the session.
     *
     * @return void
     */
    private function restoreDraft(): void
    {
        $draft = session($this->draftKey());

        if (!is_array($draft)) {
            return;
        }

        foreach (['values', 'seenValues', 'rowChanges', 'imageRemovals', 'imageEdits', 'imageOrders', 'note', 'sourceURL', 'locale'] as $property) {
            if (array_key_exists($property, $draft)) {
                $this->{$property} = $draft[$property];
            }
        }

        foreach ((array) ($draft['imageUploads'] ?? []) as $collection => $fileNames) {
            foreach ((array) $fileNames as $fileName) {
                $upload = TemporaryUploadedFile::createFromLivewire($fileName);

                if ($upload->exists()) {
                    $this->imageUploads[$collection][] = $upload;
                }
            }
        }
    }

    /**
     * The session key of the changes to the anime.
     *
     * @return string
     */
    private function draftKey(): string
    {
        return 'anime-edit-draft.' . $this->anime->id;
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
            app(ContributionService::class)->validateChangedValues($this->anime, $changedValues);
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
        if (in_array($key, self::ROW_FIELDS, true)) {
            unset($this->rowChanges[$key]);
            $this->cancelRowEdit($key);
            $this->closeReviewIfUnchanged();
            $this->refreshSummary();
            return;
        }

        if (in_array($key, self::IMAGE_FIELDS, true)) {
            $collection = Anime::contributionField($key)->mediaCollection();

            unset($this->imageOrders[$collection]);

            if ($key === 'media.' . $collection) {
                unset($this->imageUploads[$collection], $this->imageRemovals[$collection], $this->imageEdits[$collection]);
                $this->cancelImageEdit();
            }

            $this->closeReviewIfUnchanged();
            $this->refreshSummary();
            return;
        }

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

        $this->rowChanges = [];
        $this->editingRows = [];
        $this->imageUploads = [];
        $this->imageRemovals = [];
        $this->imageEdits = [];
        $this->imageOrders = [];
        $this->cancelImageEdit();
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
     * Add a related record to a list.
     *
     * @param string $key
     * @param int    $entryKey
     *
     * @return void
     */
    public function addListEntry(string $key, int $entryKey): void
    {
        if (!in_array($key, self::RELATION_FIELDS, true)) {
            return;
        }

        if (!in_array($entryKey, $this->values[$key], true)) {
            $this->values[$key][] = $entryKey;
        }

        $this->searches[$key] = '';
        $this->resetErrorBag('values.' . $key);
    }

    /**
     * Add the first match of a list's search, or the typed tag.
     *
     * @param string $key
     *
     * @return void
     */
    public function addFirstMatch(string $key): void
    {
        if ($key === 'tags') {
            $this->addTypedTag();
            return;
        }

        $entryKey = array_key_first($this->listMatches[$key] ?? []);

        if ($entryKey !== null) {
            $this->addListEntry($key, $entryKey);
        }
    }

    /**
     * Add the typed tag.
     *
     * @return void
     */
    public function addTypedTag(): void
    {
        $name = Anime::contributionField('tags')->normalizeEntry($this->searches['tags']);

        if ($name === null) {
            return;
        }

        if (is_int($name)) {
            $this->addError('values.tags', __('A new tag needs at least one letter.'));
            return;
        }

        if (mb_strlen($name) > 50) {
            $this->addError('values.tags', __('A tag can be up to 50 characters long.'));
            return;
        }

        $tagKey = Tag::where('name', '=', $name)->value('id');

        if ($tagKey !== null) {
            $this->addListEntry('tags', (int) $tagKey);
            return;
        }

        if (!array_any($this->values['tags'], fn (mixed $entry) => is_string($entry) && mb_strtolower($entry) === mb_strtolower($name))) {
            $this->values['tags'][] = $name;
        }

        $this->searches['tags'] = '';
        $this->resetErrorBag('values.tags');
    }

    /**
     * Remove a related record from a list.
     *
     * @param string $key
     * @param int    $index
     *
     * @return void
     */
    public function removeListEntry(string $key, int $index): void
    {
        if (!in_array($key, self::RELATION_FIELDS, true)) {
            return;
        }

        unset($this->values[$key][$index]);
        $this->values[$key] = array_values($this->values[$key]);
        $this->resetErrorBag('values.' . $key);
    }

    /**
     * Pick a search match for a column of a row being filled in.
     *
     * @param string $key
     * @param string $slot
     * @param string $column
     * @param string $value
     *
     * @return void
     */
    public function pickRowMatch(string $key, string $slot, string $column, string $value): void
    {
        $match = $this->rowMatches($key, $slot)[$column][$value] ?? null;

        if ($match === null) {
            return;
        }

        $this->rowDrafts[$key][$slot][$column] = $value;
        $this->rowDraftLabels[$key][$slot][$column] = ['label' => $match['label'], 'image' => $match['image'], 'musicID' => $match['musicID'] ?? null];
        $this->rowSearches[$key][$slot][$column] = '';
        $this->resetErrorBag('values.' . $key);
    }

    /**
     * Clear a picked record from a row being filled in.
     *
     * @param string $key
     * @param string $slot
     * @param string $column
     *
     * @return void
     */
    public function clearRowPick(string $key, string $slot, string $column): void
    {
        unset($this->rowDrafts[$key][$slot][$column], $this->rowDraftLabels[$key][$slot][$column]);
    }

    /**
     * Add the new row being filled in, or change the row it matches.
     *
     * @param string $key
     *
     * @return void
     */
    public function addRow(string $key): void
    {
        $entry = $this->rowFromDraft($key, 'add');

        if ($entry === null) {
            return;
        }

        $field = Anime::contributionField($key);
        $currentRow = $field->findRow($this->anime, $entry);

        if ($currentRow === $entry && !isset($this->rowChanges[$key]['removed'][$field->entryIdentity($entry)])) {
            $this->addError('values.' . $key, __('This is already on the list.'));
            return;
        }

        $this->stageRow($key, $entry, $currentRow);
        unset($this->rowDrafts[$key]['add'], $this->rowDraftLabels[$key]['add'], $this->rowSearches[$key]['add']);
        $this->refreshSummary();
    }

    /**
     * Open a row for editing in place.
     *
     * @param string $key
     * @param string $identity
     *
     * @return void
     */
    public function editRow(string $key, string $identity): void
    {
        if (!in_array($key, self::ROW_FIELDS, true)) {
            return;
        }

        $field = Anime::contributionField($key);
        $entry = $this->rowChanges[$key]['added'][$identity] ?? $field->findRow($this->anime, (array) json_decode($identity, true));

        if ($entry === null) {
            return;
        }

        $draft = match ($key) {
            'relations' => ['relation_id' => $entry['relation_id'], 'related' => $entry['related_type'] . ':' . $entry['related_id']],
            'videos' => ['url' => 'https://www.youtube.com/watch?v=' . $entry['code']] + $entry,
            default => $entry,
        };
        $labels = [];

        foreach ($this->rowInputs[$key] as $column => $input) {
            if ($input['kind'] === 'search' && filled($draft[$column] ?? null)) {
                $labels[$column] = $this->searchRecord($column, (string) $draft[$column]);
            }
        }

        $this->editingRows[$key] = $identity;
        $this->rowDrafts[$key]['edit'] = array_map(fn (mixed $value) => is_int($value) ? (string) $value : $value, $draft);
        $this->rowDraftLabels[$key]['edit'] = array_filter($labels);
        unset($this->rowSearches[$key]['edit']);
        $this->resetErrorBag('values.' . $key);
    }

    /**
     * Save the row being edited in place.
     *
     * @param string $key
     *
     * @return void
     */
    public function saveRowEdit(string $key): void
    {
        $identity = $this->editingRows[$key] ?? null;
        $entry = $identity === null ? null : $this->rowFromDraft($key, 'edit');

        if ($entry === null) {
            return;
        }

        $field = Anime::contributionField($key);
        $newIdentity = $field->entryIdentity($entry);
        $currentRow = $field->findRow($this->anime, $entry);

        if ($newIdentity !== $identity && $currentRow !== null && !isset($this->rowChanges[$key]['removed'][$newIdentity])) {
            $this->addError('values.' . $key, __('This is already on the list.'));
            return;
        }

        if ($newIdentity !== $identity) {
            $this->removeRow($key, $identity);
        }

        unset($this->rowChanges[$key]['removed'][$newIdentity], $this->rowChanges[$key]['added'][$newIdentity]);

        if ($currentRow !== $entry) {
            $this->stageRow($key, $entry, $currentRow);
        }

        $this->cancelRowEdit($key);
        $this->rowChanges = array_filter(array_map('array_filter', $this->rowChanges));
        $this->refreshSummary();
    }

    /**
     * Close the row being edited in place without saving it.
     *
     * @param string $key
     *
     * @return void
     */
    public function cancelRowEdit(string $key): void
    {
        unset($this->editingRows[$key], $this->rowDrafts[$key]['edit'], $this->rowDraftLabels[$key]['edit'], $this->rowSearches[$key]['edit']);
        $this->resetErrorBag('values.' . $key);
    }

    /**
     * Remove a row from a row list.
     *
     * @param string $key
     * @param string $identity
     *
     * @return void
     */
    public function removeRow(string $key, string $identity): void
    {
        if (!in_array($key, self::ROW_FIELDS, true)) {
            return;
        }

        $currentRow = Anime::contributionField($key)->findRow($this->anime, (array) json_decode($identity, true));
        unset($this->rowChanges[$key]['added'][$identity]);

        if ($currentRow !== null) {
            $this->rowChanges[$key]['removed'][$identity] = $currentRow;
        }

        $this->rowChanges = array_filter(array_map('array_filter', $this->rowChanges));
        $this->resetErrorBag('values.' . $key);
        $this->refreshSummary();
    }

    /**
     * Put a row of a row list back the way the form was opened with it.
     *
     * @param string $key
     * @param string $identity
     *
     * @return void
     */
    public function undoRow(string $key, string $identity): void
    {
        unset($this->rowChanges[$key]['removed'][$identity], $this->rowChanges[$key]['added'][$identity]);
        $this->rowChanges = array_filter(array_map('array_filter', $this->rowChanges));
        $this->closeReviewIfUnchanged();
        $this->refreshSummary();
    }

    /**
     * Show another page of a row list.
     *
     * @param string $key
     * @param int    $page
     *
     * @return void
     */
    public function showRowPage(string $key, int $page): void
    {
        if (in_array($key, self::ROW_FIELDS, true)) {
            $this->rowPages[$key] = max(1, $page);
            $this->cancelRowEdit($key);
        }
    }

    /**
     * The complete and valid row a draft of a row list fills in.
     *
     * @param string $key
     * @param string $slot
     *
     * @return array|null
     */
    private function rowFromDraft(string $key, string $slot): ?array
    {
        if (!in_array($key, self::ROW_FIELDS, true)) {
            return null;
        }

        $this->resetErrorBag('values.' . $key);
        $draft = $this->rowDrafts[$key][$slot] ?? [];

        foreach ($this->rowInputs[$key] as $column => $input) {
            if (($input['isRequired'] ?? false) && blank($draft[$column] ?? null)) {
                $this->addError('values.' . $key, __('Fill in :x first.', ['x' => $input['label']]));
                return null;
            }
        }

        if ($key === 'relations') {
            [$draft['related_type'], $draft['related_id']] = array_pad(explode(':', (string) ($draft['related'] ?? ''), 2), 2, null);

            if ($draft['related_type'] === $this->anime->getMorphClass() && (int) $draft['related_id'] === $this->anime->id) {
                $this->addError('values.' . $key, __('An anime can’t be related to itself.'));
                return null;
            }
        }

        if ($key === 'videos' && YouTubeEmbed::videoID((string) ($draft['url'] ?? '')) === null) {
            $this->addError('values.' . $key, __('Paste a link to a YouTube video.'));
            return null;
        }

        $entry = Anime::contributionField($key)->normalizeEntry($draft);

        try {
            app(ContributionService::class)->validateValues($this->anime, [$key => [$entry]]);
        } catch (ValidationException $exception) {
            $this->addError('values.' . $key, collect($exception->errors())->flatten()->first());
            return null;
        }

        return $entry;
    }

    /**
     * Note a row as added, or as changed when the list holds it.
     *
     * @param string     $key
     * @param array      $entry
     * @param array|null $currentRow
     *
     * @return void
     */
    private function stageRow(string $key, array $entry, ?array $currentRow): void
    {
        $identity = Anime::contributionField($key)->entryIdentity($entry);
        unset($this->rowChanges[$key]['removed'][$identity], $this->rowChanges[$key]['added'][$identity]);

        if ($currentRow !== null && $currentRow !== $entry) {
            $this->rowChanges[$key]['removed'][$identity] = $currentRow;
        }

        if ($currentRow !== $entry) {
            $this->rowChanges[$key]['added'][$identity] = $entry;
        }

        $this->rowChanges = array_filter(array_map('array_filter', $this->rowChanges));
    }

    /**
     * Show the new change count in the change bar and the section list.
     *
     * @return void
     */
    private function refreshSummary(): void
    {
        unset($this->changedKeys, $this->sectionStates, $this->changeCount, $this->changedNames);

        foreach (['change-bar', 'section-list'] as $island) {
            if (array_any($this->getIslands(), fn (array $registeredIsland) => $registeredIsland['name'] === $island)) {
                $this->renderIsland($island);
            }
        }
    }

    /**
     * Check an image picked for a collection and add it to the uploads.
     *
     * @param mixed  $value
     * @param string $collection
     *
     * @return void
     */
    public function updatedNewImages(mixed $value, string $collection): void
    {
        if (!in_array($collection, self::IMAGE_COLLECTIONS, true)) {
            unset($this->newImages[$collection]);
            return;
        }

        $this->resetErrorBag('values.media.' . $collection);
        $validator = Validator::make(['image' => $value], [
            'image' => ['required', 'image', 'mimes:jpeg,png,webp,avif,gif', 'max:5120'],
        ], [], ['image' => __('image')]);

        if ($validator->fails()) {
            $this->addError('values.media.' . $collection, $validator->errors()->first('image'));
            unset($this->newImages[$collection]);
            return;
        }

        $isSingle = Anime::contributionField('media.' . $collection)->isSingleImage();

        if (!$isSingle && count($this->imageUploads[$collection] ?? []) >= self::UPLOAD_LIMIT) {
            $this->addError('values.media.' . $collection, __('You can upload up to :count images at a time.', ['count' => self::UPLOAD_LIMIT]));
            unset($this->newImages[$collection]);
            return;
        }

        $this->imageUploads[$collection] = $isSingle ? [$value] : [...($this->imageUploads[$collection] ?? []), $value];
        unset($this->newImages[$collection]);
    }

    /**
     * Drop an uploaded image before it's submitted.
     *
     * @param string $collection
     * @param int    $index
     *
     * @return void
     */
    public function removeUpload(string $collection, int $index): void
    {
        unset($this->imageUploads[$collection][$index]);
        $this->imageUploads[$collection] = array_values($this->imageUploads[$collection] ?? []);
        $this->imageUploads = array_filter($this->imageUploads);
        $this->closeReviewIfUnchanged();
    }

    /**
     * Remove one of the anime's images.
     *
     * @param string $collection
     * @param string $uuid
     *
     * @return void
     */
    public function removeImage(string $collection, string $uuid): void
    {
        if (in_array($collection, self::IMAGE_COLLECTIONS, true) && in_array($uuid, array_column($this->anime->contributionValue('media.' . $collection), 'uuid'), true)) {
            $this->imageRemovals[$collection][$uuid] = true;
            $this->refreshSummary();
        }
    }

    /**
     * Keep an image that was removed.
     *
     * @param string $collection
     * @param string $uuid
     *
     * @return void
     */
    public function undoImage(string $collection, string $uuid): void
    {
        unset($this->imageRemovals[$collection][$uuid]);
        $this->imageRemovals = array_filter($this->imageRemovals);
        $this->closeReviewIfUnchanged();
    }

    /**
     * The anime's images in each collection with their addresses.
     *
     * @return array
     */
    #[Computed]
    public function currentImages(): array
    {
        $images = [];

        foreach (self::IMAGE_COLLECTIONS as $collection) {
            $order = $this->imageOrders[$collection] ?? [];
            $images[$collection] = $this->anime->media()
                ->where('collection_name', '=', $collection)
                ->orderBy('order_column')
                ->orderBy('id')
                ->get()
                ->sortBy(fn (Media $media) => in_array($media->uuid, $order, true) ? array_search($media->uuid, $order, true) : PHP_INT_MAX)
                ->mapWithKeys(fn (Media $media) => [$media->uuid => [
                    'url' => $media->smallestCopyUrl(),
                    'fullUrl' => $media->getFullUrl(),
                    'fileName' => $media->file_name,
                    'size' => Number::fileSize($media->size, precision: 1),
                    'type' => strtoupper(Str::after($media->mime_type, '/')),
                    'properties' => array_merge(
                        array_intersect_key($media->custom_properties, array_flip(ContributionField::IMAGE_PROPERTIES)),
                        $this->imageEdits[$collection][$media->uuid] ?? [],
                    ),
                    'isEdited' => isset($this->imageEdits[$collection][$media->uuid]),
                ]])
                ->all();
        }

        return $images;
    }

    /**
     * Open an image's properties for editing in place.
     *
     * @param string $collection
     * @param string $uuid
     *
     * @return void
     */
    public function editImage(string $collection, string $uuid): void
    {
        $image = $this->currentImages[$collection][$uuid] ?? null;

        if ($image === null) {
            return;
        }

        $this->editingImage = ['collection' => $collection, 'uuid' => $uuid];
        $this->imageDraft = array_map(fn (mixed $value) => $value === null ? '' : (string) $value, array_merge(array_fill_keys(ContributionField::IMAGE_PROPERTIES, null), $image['properties']));
        $this->isImageDetailsOpen = true;
        $this->resetErrorBag('values.media.' . $collection);
    }

    /**
     * Save the properties of the image being edited in place.
     *
     * @return void
     */
    public function saveImageEdit(): void
    {
        ['collection' => $collection, 'uuid' => $uuid] = $this->editingImage + ['collection' => null, 'uuid' => null];
        $key = 'media.' . $collection;
        $current = collect(Anime::contributionField($key)->normalize($this->anime->contributionValue($key)))->firstWhere('uuid', $uuid);

        if ($current === null) {
            $this->cancelImageEdit();
            return;
        }

        $edited = Anime::contributionField($key)->normalizeEntry(array_merge($current, $this->imageDraft, ['uuid' => $uuid]));

        try {
            app(ContributionService::class)->validateValues($this->anime, [$key => [$edited]]);
        } catch (ValidationException $exception) {
            $this->addError('values.' . $key, collect($exception->errors())->flatten()->first());
            return;
        }

        if ($edited === $current) {
            unset($this->imageEdits[$collection][$uuid]);
        } else {
            $this->imageEdits[$collection][$uuid] = array_diff_assoc(array_intersect_key($edited, array_flip(ContributionField::IMAGE_PROPERTIES)), $current);
        }

        $this->imageEdits = array_filter($this->imageEdits);
        $this->cancelImageEdit();
        $this->refreshSummary();
    }

    /**
     * Close the image being edited in place without saving it.
     *
     * @return void
     */
    public function cancelImageEdit(): void
    {
        $this->editingImage = [];
        $this->imageDraft = [];
        $this->isImageDetailsOpen = false;
    }

    /**
     * Close the image being edited when its details are dismissed.
     *
     * @param bool $isOpen
     *
     * @return void
     */
    public function updatedIsImageDetailsOpen(bool $isOpen): void
    {
        if (!$isOpen) {
            $this->cancelImageEdit();
        }
    }

    /**
     * Move an image to a new place in its collection's order.
     *
     * @param string $item     The collection and UUID joined by a colon.
     * @param int    $position
     *
     * @return void
     */
    public function sortImages(string $item, int $position): void
    {
        [$collection, $uuid] = array_pad(explode(':', $item, 2), 2, '');

        if (!in_array($collection, self::IMAGE_COLLECTIONS, true)) {
            return;
        }

        $currentOrder = $this->anime->contributionValue('media.' . $collection . '_order');
        $order = array_values(array_diff($this->imageOrders[$collection] ?? $currentOrder, [$uuid]));

        if (count($order) + 1 !== count($currentOrder)) {
            return;
        }

        array_splice($order, max(0, min($position, count($order))), 0, [$uuid]);

        if ($order === $currentOrder) {
            unset($this->imageOrders[$collection]);
        } else {
            $this->imageOrders[$collection] = $order;
        }

        $this->refreshSummary();
    }

    /**
     * The image changes as the service takes them.
     *
     * @param array $stagedMedia The images staged on the anime.
     * @param bool  $isStaging
     *
     * @return array
     */
    private function imageChangedValues(array &$stagedMedia = [], bool $isStaging = false): array
    {
        $changedValues = [];

        foreach (self::IMAGE_COLLECTIONS as $collection) {
            $key = 'media.' . $collection;
            $field = Anime::contributionField($key);
            $currentImages = $field->keyByIdentity($this->anime->contributionValue($key));
            $currentImages = array_combine(array_column($currentImages, 'uuid'), array_values($currentImages));
            $uploads = $this->imageUploads[$collection] ?? [];
            $removedUUIDs = array_keys($this->imageRemovals[$collection] ?? []);

            if (!empty($uploads) && $field->isSingleImage()) {
                $removedUUIDs = array_values(array_unique([...$removedUUIDs, ...array_keys($currentImages)]));
            }

            $seenImages = array_values(array_intersect_key($currentImages, array_flip($removedUUIDs)));
            $newImages = [];

            foreach ($this->imageEdits[$collection] ?? [] as $uuid => $properties) {
                if (isset($currentImages[$uuid]) && !in_array($uuid, $removedUUIDs, true)) {
                    $seenImages[] = $currentImages[$uuid];
                    $newImages[] = $field->normalizeEntry(array_merge($currentImages[$uuid], $properties));
                }
            }

            foreach ($uploads as $index => $upload) {
                if (!$isStaging) {
                    $newImages[] = ['uuid' => 'upload:' . $collection . ':' . $index];
                    continue;
                }

                $media = $this->anime->addMedia($upload->getRealPath())
                    ->usingFileName($upload->getClientOriginalName())
                    ->toMediaCollection(ImageTransformingFileAdder::STAGED_PREFIX . $collection);
                $stagedMedia[] = $media;
                $newImages[] = ['uuid' => $media->uuid];
            }

            if (!empty($seenImages) || !empty($newImages)) {
                $changedValues[$key] = [$seenImages ?: null, $newImages ?: null];
            }
        }

        foreach ($this->imageOrders as $collection => $order) {
            $currentOrder = $this->anime->contributionValue('media.' . $collection . '_order');

            if ($order !== $currentOrder) {
                $changedValues['media.' . $collection . '_order'] = [$currentOrder, $order];
            }
        }

        return $changedValues;
    }

    /**
     * Close the review once nothing is left to review.
     *
     * @return void
     */
    private function closeReviewIfUnchanged(): void
    {
        if (empty($this->changedValues())) {
            $this->isReviewing = false;
        }
    }

    /**
     * Put one entry of a list back the way the form was opened with it.
     *
     * @param string     $key
     * @param int|string $entry
     *
     * @return void
     */
    public function undoListEntry(string $key, int|string $entry): void
    {
        if (!in_array($key, self::RELATION_FIELDS, true)) {
            return;
        }

        $seenEntries = (array) ($this->seenValues[$key] ?? []);
        $this->values[$key] = array_values(array_filter($this->values[$key], fn (mixed $value) => $value !== $entry));

        if (in_array($entry, $seenEntries, true)) {
            $this->values[$key][] = $entry;
        }

        $this->resetErrorBag('values.' . $key);

        if (empty($this->changedValues())) {
            $this->isReviewing = false;
        }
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
            $contributionService->validateChangedValues($this->anime, array_diff_key($changedValues, array_flip(self::IMAGE_FIELDS)));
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
            'sourceURL.required' => __('Add a source. Only changes to synopses, taglines, and other names can go without one.'),
        ], ['sourceURL' => __('source')])->validate();

        $stagedMedia = [];
        $isSubmitted = false;

        try {
            $changedValues = [...array_diff_key($this->changedValues(), array_flip(self::IMAGE_FIELDS)), ...$this->imageChangedValues($stagedMedia, true)];
            $contribution = $contributionService->submit($this->anime, $changedValues, $user, trim($this->note) ?: null, trim($this->sourceURL) ?: null);
            $isSubmitted = true;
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
        } finally {
            if (!$isSubmitted) {
                foreach ($stagedMedia as $media) {
                    $media->delete();
                }
            }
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

        $this->isDraftFinished = true;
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
     * The number of changes the review lists.
     *
     * @return int
     */
    #[Computed]
    public function changeCount(): int
    {
        return array_sum(array_column($this->sectionStates, 'changes'));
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

        foreach ($this->changedValues() as $key => $value) {
            $states[$this->sectionOf($key)]['changes'] += $this->changeCountOf($key, $value);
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
        $changedValues = array_diff_key($this->changedValues(), array_flip([...self::ROW_FIELDS, ...self::IMAGE_FIELDS]));
        $listValues = array_intersect_key($changedValues, array_flip(self::RELATION_FIELDS));
        $changedValues = array_diff_key($changedValues, $listValues);
        $formatter = ContributionFormatter::forFields($this->anime, array_map(
            fn (array $value) => array_values(array_filter($value, fn (mixed $item) => $item !== null)),
            $changedValues,
        ));

        $user = auth()->user();
        $contributionService = app(ContributionService::class);
        $contributorLocks = $contributionService->contributorLocks($this->anime);
        $reviewChanges = [];

        foreach ($changedValues as $key => [$oldValue, $newValue]) {
            $risk = Anime::contributionField($key)->riskFor($oldValue, $newValue);
            $reviewChanges[] = [
                'id' => $key,
                'key' => $key,
                'entry' => null,
                'label' => $formatter->fieldLabel($key),
                'textDiff' => $formatter->fieldTextDiff($key, $oldValue, $newValue),
                'oldValue' => $formatter->fieldValue($key, $oldValue),
                'newValue' => $formatter->fieldValue($key, $newValue),
                'isRemoval' => false,
                'goesLive' => $user !== null && $contributionService->goesLive($key, $risk, $user, $contributorLocks),
                'risk' => $risk,
            ];
        }

        foreach ($listValues as $key => [$oldEntries, $newEntries]) {
            $field = Anime::contributionField($key);
            $oldEntries = (array) $oldEntries;
            $newEntries = (array) $newEntries;
            $entryChanges = [
                ...array_map(fn (int|string $entry) => [$entry, false], array_filter($newEntries, fn (int|string $entry) => !in_array($entry, $oldEntries, true))),
                ...array_map(fn (int|string $entry) => [$entry, true], array_filter($oldEntries, fn (int|string $entry) => !in_array($entry, $newEntries, true))),
            ];

            foreach ($entryChanges as [$entry, $isRemoval]) {
                $risk = $isRemoval ? $field->riskFor($entry, null) : $field->riskFor(null, $entry);
                $name = $this->listNames[$key][$entry] ?? (string) $entry;
                $reviewChanges[] = [
                    'id' => $key . '-' . md5(json_encode($entry)),
                    'key' => $key,
                    'entry' => $entry,
                    'label' => $isRemoval ? __('Removed from :x', ['x' => $field->name]) : __('Added to :x', ['x' => $field->name]),
                    'textDiff' => null,
                    'oldValue' => $isRemoval ? $name : null,
                    'newValue' => $isRemoval ? null : $name,
                    'isRemoval' => $isRemoval,
                    'goesLive' => $user !== null && $contributionService->goesLive($key, $risk, $user, $contributorLocks),
                    'risk' => $risk,
                ];
            }
        }

        foreach (self::ROW_FIELDS as $key) {
            $removedRows = $this->rowChanges[$key]['removed'] ?? [];
            $addedRows = $this->rowChanges[$key]['added'] ?? [];

            if (empty($removedRows) && empty($addedRows)) {
                continue;
            }

            $field = Anime::contributionField($key);
            $presentations = array_combine(
                [...array_map(fn (string $identity) => 'removed' . $identity, array_keys($removedRows)), ...array_map(fn (string $identity) => 'added' . $identity, array_keys($addedRows))],
                $field->presentRows([...array_values($removedRows), ...array_values($addedRows)]),
            );
            $descriptions = array_map(fn (array $presentation) => $presentation['text'], $presentations);

            foreach (array_keys($removedRows + $addedRows) as $identity) {
                $oldRow = $removedRows[$identity] ?? null;
                $newRow = $addedRows[$identity] ?? null;
                $risk = $field->riskFor($oldRow, $newRow);
                $reviewChanges[] = [
                    'id' => $key . '-' . md5($identity),
                    'key' => $key,
                    'entry' => $identity,
                    'label' => match (true) {
                        $newRow === null => __('Removed from :x', ['x' => $field->name]),
                        $oldRow === null => __('Added to :x', ['x' => $field->name]),
                        default => __('Changed in :x', ['x' => $field->name]),
                    },
                    'textDiff' => null,
                    'oldValue' => $oldRow === null ? null : $descriptions['removed' . $identity],
                    'newValue' => $newRow === null ? null : $descriptions['added' . $identity],
                    'oldImages' => $newRow === null ? array_values(array_filter($presentations['removed' . $identity]['images'])) : [],
                    'newImages' => $newRow === null ? [] : array_values(array_filter($presentations['added' . $identity]['images'])),
                    'isRemoval' => $newRow === null,
                    'goesLive' => $user !== null && $contributionService->goesLive($key, $risk, $user, $contributorLocks),
                    'risk' => $risk,
                ];
            }
        }

        foreach ($this->imageChangedValues() as $key => [$oldValue, $newValue]) {
            $field = Anime::contributionField($key);
            $collection = $field->mediaCollection();
            $risk = $field->risk;
            $imageChange = fn (string $id, string $label, array $oldImages, array $newImages, string $undoCall, ?string $oldValue = null, ?string $newValue = null) => [
                'id' => $key . '-' . $id,
                'key' => $key,
                'entry' => $id,
                'label' => $label,
                'textDiff' => null,
                'oldValue' => $oldValue,
                'newValue' => $newValue,
                'oldImages' => $oldImages,
                'newImages' => $newImages,
                'undoCall' => $undoCall,
                'isRemoval' => empty($newImages) && $newValue === null,
                'goesLive' => $user !== null && $contributionService->goesLive($key, $risk, $user, $contributorLocks),
                'risk' => $risk,
            ];
            $imageUrl = fn (string $uuid) => $this->currentImages[$collection][$uuid]['url'] ?? null;

            if ($field->location === ContributionFieldLocation::MediaOrder) {
                $newImages = array_values(array_filter(array_map($imageUrl, array_slice((array) $newValue, 0, 4))));
                $reviewChanges[] = $imageChange('order', $field->name, [], $newImages, 'undo(' . Js::from($key) . ')');
                continue;
            }

            $newByUUID = array_column((array) $newValue, null, 'uuid');

            foreach ((array) $oldValue as $oldImage) {
                $uuid = $oldImage['uuid'];

                if (isset($newByUUID[$uuid])) {
                    [$oldText, $newText] = $field->describeRows([$oldImage, $newByUUID[$uuid]]);
                    $reviewChanges[] = $imageChange($uuid, __('Changed in :x', ['x' => $field->name]), [], array_filter([$imageUrl($uuid)]), 'undo(' . Js::from($key) . ')', $oldText, $newText);
                    continue;
                }

                $undoCall = isset($this->imageRemovals[$collection][$uuid])
                    ? 'undoImage(' . Js::from($collection) . ', ' . Js::from($uuid) . ')'
                    : 'undo(' . Js::from($key) . ')';
                $reviewChanges[] = $imageChange($uuid, __('Removed from :x', ['x' => $field->name]), array_values(array_filter([$imageUrl($uuid)])), [], $undoCall);
            }

            foreach ($this->imageUploads[$collection] ?? [] as $index => $upload) {
                $reviewChanges[] = $imageChange('upload-' . $index, __('Added to :x', ['x' => $field->name]), [], [$upload->temporaryUrl()], 'removeUpload(' . Js::from($collection) . ', ' . $index . ')');
            }
        }

        return $reviewChanges;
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
        $keys = [...$this->keys(), ...self::ROW_FIELDS, ...self::IMAGE_FIELDS];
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
            'related' => __('Related Titles'),
            'people' => __('Cast & Staff'),
            'songs' => __('Songs'),
            'videos' => __('Videos'),
            'images' => __('Images'),
        ];
    }

    /**
     * The inputs filling in a new row of each row list.
     *
     * @return array
     */
    #[Computed]
    public function rowInputs(): array
    {
        $languages = Language::orderBy('name')->pluck('name', 'id')->all();

        return [
            'relations' => [
                'relation_id' => ['kind' => 'select', 'label' => __('Relation'), 'options' => Relation::orderBy('name')->pluck('name', 'id')->all(), 'isRequired' => true],
                'related' => ['kind' => 'search', 'label' => __('Title'), 'placeholder' => __('Case Closed'), 'isRequired' => true],
            ],
            'cast' => [
                'character_id' => ['kind' => 'search', 'label' => __('Character'), 'placeholder' => __('Conan Edogawa'), 'isRequired' => true],
                'person_id' => ['kind' => 'search', 'label' => __('Voice Actor'), 'placeholder' => __('Takayama, Minami')],
                'language_id' => ['kind' => 'select', 'label' => __('Language'), 'options' => $languages],
                'cast_role_id' => ['kind' => 'select', 'label' => __('Role'), 'options' => CastRole::orderBy('name')->pluck('name', 'id')->all(), 'isRequired' => true],
            ],
            'staff' => [
                'person_id' => ['kind' => 'search', 'label' => __('Person'), 'placeholder' => __('Aoyama, Gosho'), 'isRequired' => true],
                'staff_role_id' => ['kind' => 'select', 'label' => __('Role'), 'options' => StaffRole::orderBy('name')->pluck('name', 'id')->all(), 'isRequired' => true],
            ],
            'songs' => [
                'song_id' => ['kind' => 'search', 'label' => __('Song'), 'placeholder' => __('Mune ga Dokidoki'), 'isRequired' => true, 'isSquare' => true],
                'type' => ['kind' => 'select', 'label' => __('Type'), 'options' => SongType::asSelectArray(), 'isRequired' => true],
                'position' => ['kind' => 'number', 'label' => __('Number'), 'placeholder' => '1'],
                'episodes' => ['kind' => 'text', 'label' => __('Episodes'), 'placeholder' => '1-30'],
            ],
            'videos' => [
                'url' => ['kind' => 'text', 'label' => __('YouTube Link'), 'placeholder' => 'https://www.youtube.com/watch?v=', 'isRequired' => true],
                'type' => ['kind' => 'select', 'label' => __('Type'), 'options' => VideoType::asSelectArray(), 'isRequired' => true],
                'language_id' => ['kind' => 'select', 'label' => __('Language'), 'options' => $languages],
                'is_sub' => ['kind' => 'checkbox', 'label' => __('Subtitled')],
                'is_dub' => ['kind' => 'checkbox', 'label' => __('Dubbed')],
            ],
        ];
    }

    /**
     * The records matching each searched column of a row being filled in.
     *
     * @param string $key
     * @param string $slot
     *
     * @return array Each match's name, detail line and picture by the value it fills in.
     */
    public function rowMatches(string $key, string $slot): array
    {
        if (isset($this->rowMatchCache[$key][$slot])) {
            return $this->rowMatchCache[$key][$slot];
        }

        $rowMatches = [];

        foreach ((array) ($this->rowSearches[$key][$slot] ?? []) as $column => $search) {
            $search = trim((string) $search);

            if ($search !== '' && ($this->rowInputs[$key][$column]['kind'] ?? null) === 'search') {
                $rowMatches[$column] = $this->searchRecords($column, '%' . addcslashes($search, '%_\\') . '%');
            }
        }

        return $this->rowMatchCache[$key][$slot] = $rowMatches;
    }

    /**
     * The shown page of a row list with each row's state.
     *
     * @param string $key
     *
     * @return array
     */
    public function rowPage(string $key): array
    {
        if (isset($this->rowPageCache[$key])) {
            return $this->rowPageCache[$key];
        }

        $field = Anime::contributionField($key);
        $total = $field->rowQuery($this->anime)->count();
        $lastPage = max(1, (int) ceil($total / self::ROWS_PER_PAGE));
        $page = min($this->rowPages[$key] ?? 1, $lastPage);
        $entries = $field->rowQuery($this->anime)
            ->offset(($page - 1) * self::ROWS_PER_PAGE)
            ->limit(self::ROWS_PER_PAGE)
            ->get()
            ->map(fn (object $row) => $field->normalizeEntry((array) $row))
            ->filter()
            ->values()
            ->all();
        $addedRows = $this->rowChanges[$key]['added'] ?? [];
        $newRows = array_diff_key($addedRows, $this->rowChanges[$key]['removed'] ?? []);
        $shownEntries = array_map(fn (array $entry) => $addedRows[$field->entryIdentity($entry)] ?? $entry, $entries);
        $presentations = $field->presentRows([...array_values($newRows), ...$shownEntries]);
        $rows = [];

        foreach (array_keys($newRows) as $index => $identity) {
            $rows[] = ['identity' => $identity, 'state' => 'added'] + $presentations[$index];
        }

        foreach ($entries as $index => $entry) {
            $identity = $field->entryIdentity($entry);
            $rows[] = [
                'identity' => $identity,
                'state' => match (true) {
                    isset($addedRows[$identity]) => 'changed',
                    isset($this->rowChanges[$key]['removed'][$identity]) => 'removed',
                    default => null,
                },
            ] + $presentations[count($newRows) + $index];
        }

        return $this->rowPageCache[$key] = ['rows' => $rows, 'page' => $page, 'lastPage' => $lastPage, 'total' => $total];
    }

    /**
     * The records a searched column can pick from.
     *
     * @param string $column
     * @param string $like
     *
     * @return array Each record's name, detail line and picture by the value it fills in.
     */
    private function searchRecords(string $column, string $like): array
    {
        [$withImages, $firstImage, $titleDetail] = EntryPresentation::callables();

        return match ($column) {
            'related' => collect(Anime::RELATED_TYPES)
                ->flatMap(fn (string $type) => $type::query()
                    ->with(['translation', ...$withImages(MediaCollection::Poster)])
                    ->where(fn ($query) => $query->whereTranslationLike('title', $like)->orWhere('original_title', 'like', $like))
                    ->limit(4)
                    ->get()
                    ->reject(fn (Model $title) => $title->is($this->anime))
                    ->mapWithKeys(fn (Model $title) => [$type . ':' . $title->getKey() => [
                        'label' => $title->title,
                        'detail' => $titleDetail($title),
                        'image' => $firstImage($title, MediaCollection::Poster, 'anime_poster'),
                    ]]))
                ->all(),
            'person_id' => Person::query()
                ->with($withImages(MediaCollection::Profile))
                ->where(fn ($query) => $query->whereRaw("CONCAT_WS(', ', last_name, first_name) LIKE ?", [$like])
                    ->orWhereRaw("CONCAT_WS(' ', first_name, last_name) LIKE ?", [$like])
                    ->orWhereRaw("CONCAT_WS('', family_name, given_name) LIKE ?", [$like]))
                ->limit(self::SEARCH_LIMIT)
                ->get(['id', 'first_name', 'last_name', 'family_name', 'given_name'])
                ->mapWithKeys(fn (Person $person) => [(string) $person->id => [
                    'label' => $person->full_name,
                    'detail' => trim($person->family_name . $person->given_name) ?: null,
                    'image' => $firstImage($person, MediaCollection::Profile, 'person_poster'),
                ]])
                ->all(),
            'character_id' => $this->characterRecords(Character::query()
                ->with(['translation', ...$withImages(MediaCollection::Profile)])
                ->whereTranslationLike('name', $like)
                ->limit(self::SEARCH_LIMIT)
                ->get()),
            'song_id' => Song::query()
                ->with(['translation', ...$withImages(MediaCollection::Artwork)])
                ->where(fn ($query) => $query->whereTranslationLike('title', $like)->orWhere('original_title', 'like', $like))
                ->limit(self::SEARCH_LIMIT)
                ->get()
                ->mapWithKeys(fn (Song $song) => [(string) $song->id => [
                    'label' => $song->title,
                    'detail' => $song->artist ?: null,
                    'image' => $firstImage($song, MediaCollection::Artwork, 'music_album'),
                    'musicID' => $song->am_id,
                ]])
                ->all(),
            default => [],
        };
    }

    /**
     * Characters as search records, each with the title it first appears in.
     *
     * @param EloquentCollection $characters
     *
     * @return array
     */
    private function characterRecords(EloquentCollection $characters): array
    {
        [, $firstImage] = EntryPresentation::callables();
        $firstTitleIDs = MediaCast::query()
            ->join(Casting::TABLE_NAME, Casting::TABLE_NAME . '.id', '=', MediaCast::TABLE_NAME . '.casting_id')
            ->whereIn(Casting::TABLE_NAME . '.character_id', $characters->modelKeys())
            ->where(MediaCast::TABLE_NAME . '.model_type', '=', $this->anime->getMorphClass())
            ->groupBy(Casting::TABLE_NAME . '.character_id')
            ->selectRaw(Casting::TABLE_NAME . '.character_id, MIN(' . MediaCast::TABLE_NAME . '.model_id) AS model_id')
            ->pluck('model_id', 'character_id');
        $titles = Anime::withoutGlobalScopes()
            ->with('translation')
            ->whereKey($firstTitleIDs->values())
            ->get()
            ->keyBy('id');

        return $characters->mapWithKeys(fn (Character $character) => [(string) $character->id => [
            'label' => $character->name,
            'detail' => $titles->get($firstTitleIDs->get($character->id))?->title,
            'image' => $firstImage($character, MediaCollection::Profile, 'person_poster'),
        ]])->all();
    }

    /**
     * The name and picture of the record a searched column holds.
     *
     * @param string $column
     * @param string $value
     *
     * @return array|null
     */
    private function searchRecord(string $column, string $value): ?array
    {
        [$withImages, $firstImage] = EntryPresentation::callables();

        if ($column === 'related') {
            [$type, $id] = array_pad(explode(':', $value, 2), 2, null);
            $title = in_array($type, Anime::RELATED_TYPES, true)
                ? $type::withoutGlobalScopes()->with(['translation', ...$withImages(MediaCollection::Poster)])->find($id)
                : null;

            return $title === null ? null : ['label' => $title->title, 'image' => $firstImage($title, MediaCollection::Poster, 'anime_poster')];
        }

        [$model, $collection, $nameAttribute, $placeholder] = match ($column) {
            'person_id' => [Person::class, MediaCollection::Profile, 'full_name', 'person_poster'],
            'character_id' => [Character::class, MediaCollection::Profile, 'name', 'person_poster'],
            'song_id' => [Song::class, MediaCollection::Artwork, 'title', 'music_album'],
            default => [null, null, null, null],
        };
        $eagerLoads = $column === 'person_id' ? $withImages($collection) : ['translation', ...$withImages((string) $collection)];
        $record = $model === null ? null : $model::withoutGlobalScopes()->with($eagerLoads)->find($value);

        return $record === null ? null : [
            'label' => $record->{$nameAttribute},
            'image' => $firstImage($record, $collection, $placeholder),
            'musicID' => $record instanceof Song ? $record->am_id : null,
        ];
    }

    /**
     * The names of the relation list cards.
     *
     * @return array
     */
    #[Computed]
    public function relationCardNames(): array
    {
        return [
            'genres' => __('Genres & Tags'),
            'studios' => __('Studios'),
            'languages' => __('Languages'),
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
            'genres' => __('Another genre'),
            'themes' => __('Another theme'),
            'tags' => __('Another tag'),
            'studios' => __('Another studio'),
            'producers' => __('Another producer'),
            'licensors' => __('Another licensor'),
            'audio_languages' => __('Another language'),
            'subtitle_languages' => __('Another language'),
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
     * The name of each related record in the lists keyed by list and record.
     *
     * @return array
     */
    #[Computed]
    public function listNames(): array
    {
        $listNames = [];

        foreach (self::RELATION_FIELDS as $key) {
            $entries = [...(array) ($this->seenValues[$key] ?? []), ...(array) ($this->values[$key] ?? [])];
            $entryKeys = array_values(array_unique(array_filter($entries, fn (mixed $entry) => is_int($entry))));
            $relatedModel = Anime::contributionField($key)->relatedModel();
            $listNames[$key] = empty($entryKeys) ? [] : $relatedModel::withoutGlobalScopes()
                ->whereKey($entryKeys)
                ->pluck('name', 'id')
                ->all();

            foreach ($entries as $entry) {
                if (is_string($entry)) {
                    $listNames[$key][$entry] = $entry;
                }
            }
        }

        return $listNames;
    }

    /**
     * The records matching each list's search that the list doesn't hold yet.
     *
     * @return array
     */
    #[Computed]
    public function listMatches(): array
    {
        $listMatches = [];

        foreach (self::RELATION_FIELDS as $key) {
            $search = trim($this->searches[$key] ?? '');

            if ($search === '') {
                $listMatches[$key] = [];
                continue;
            }

            $relatedModel = Anime::contributionField($key)->relatedModel();
            $listMatches[$key] = $relatedModel::query()
                ->when($relatedModel === Studio::class, fn ($query) => $query->where('type', '=', StudioType::Anime))
                ->where('name', 'like', '%' . addcslashes($search, '%_\\') . '%')
                ->whereKeyNot(array_values(array_filter($this->values[$key], fn (mixed $entry) => is_int($entry))))
                ->orderByRaw('name = ? DESC, name LIKE ? DESC', [$search, addcslashes($search, '%_\\') . '%'])
                ->orderBy('name')
                ->limit(self::SEARCH_LIMIT)
                ->pluck('name', 'id')
                ->all();
        }

        return $listMatches;
    }

    /**
     * The name of the typed tag when no tag has it yet.
     *
     * @return string|null
     */
    #[Computed]
    public function newTagName(): ?string
    {
        $name = Anime::contributionField('tags')->normalizeEntry($this->searches['tags']);

        return is_string($name) && Tag::where('name', '=', $name)->doesntExist() ? $name : null;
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

        foreach (self::ROW_FIELDS as $key) {
            $removedRows = array_values($this->rowChanges[$key]['removed'] ?? []);
            $addedRows = array_values($this->rowChanges[$key]['added'] ?? []);

            if (!empty($removedRows) || !empty($addedRows)) {
                $changedValues[$key] = [$removedRows ?: null, $addedRows ?: null];
            }
        }

        return [...$changedValues, ...$this->imageChangedValues()];
    }

    /**
     * The number of changes a changed field makes.
     *
     * @param string $key
     * @param array  $value The value seen and the new value.
     *
     * @return int
     */
    private function changeCountOf(string $key, array $value): int
    {
        if (in_array($key, self::ROW_FIELDS, true)) {
            return count(($this->rowChanges[$key]['removed'] ?? []) + ($this->rowChanges[$key]['added'] ?? []));
        }

        if (in_array($key, self::IMAGE_FIELDS, true) && !str_ends_with($key, '_order')) {
            return count(array_unique([...array_column((array) $value[0], 'uuid'), ...array_column((array) $value[1], 'uuid')]));
        }

        if (!in_array($key, self::RELATION_FIELDS, true)) {
            return 1;
        }

        [$oldEntries, $newEntries] = [(array) $value[0], (array) $value[1]];

        return count(array_filter($newEntries, fn (int|string $entry) => !in_array($entry, $oldEntries, true)))
            + count(array_filter($oldEntries, fn (int|string $entry) => !in_array($entry, $newEntries, true)));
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
        $keys = array_values(array_diff(array_merge(...array_values(self::SECTIONS)), self::ROW_FIELDS, self::IMAGE_FIELDS));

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
            in_array($key, self::LIST_FIELDS, true), in_array($key, self::RELATION_FIELDS, true) => array_values((array) $value),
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

        return match (true) {
            in_array($key, self::RELATION_FIELDS, true) => array_values((array) $value),
            $key === 'is_nsfw' => (bool) $value,
            default => $value,
        };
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
