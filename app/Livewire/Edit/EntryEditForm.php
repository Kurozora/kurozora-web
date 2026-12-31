<?php

namespace App\Livewire\Edit;

use App\Embeds\YouTubeEmbed;
use App\Enums\CastRole;
use App\Enums\ContributionFieldLocation;
use App\Enums\ContributionRisk;
use App\Enums\ContributionStatus;
use App\Enums\DayOfWeek;
use App\Enums\GameMode;
use App\Enums\Language;
use App\Enums\MediaCollection;
use App\Enums\MediaRelationType;
use App\Enums\PlayerPerspective;
use App\Enums\SeasonOfYear;
use App\Enums\SongType;
use App\Enums\StaffRole;
use App\Enums\TvRating;
use App\Enums\VideoType;
use App\Exceptions\ContributionConflictException;
use App\Models\Anime;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Genre;
use App\Models\Manga;
use App\Models\MediaCast;
use App\Models\MediaPlatform;
use App\Models\Person;
use App\Models\Platform;
use App\Models\Provider;
use App\Models\Song;
use App\Models\Studio;
use App\Models\Tag;
use App\Models\Theme;
use App\Services\ContributionService;
use App\Support\ContributionField;
use App\Support\ContributionFormatter;
use App\Support\EntryPresentation;
use Astrotomic\Translatable\Locales;
use BenSampo\Enum\Enum;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use App\Models\Media;
use App\Support\Media\EditImageUploads;
use App\Support\Media\ImageTransformingFileAdder;
use Illuminate\Support\Arr;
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

abstract class EntryEditForm extends Component
{
    use WithFileUploads;

    /**
     * The column fields in each section of the form.
     *
     * @var array
     */
    const array SECTIONS = [];

    /**
     * The image collections edited on the form.
     *
     * @var string[]
     */
    const array IMAGE_COLLECTIONS = [];

    /**
     * The fields holding images and their order.
     *
     * @var string[]
     */
    const array IMAGE_FIELDS = [];

    /**
     * The fields holding uploaded synced lyrics.
     *
     * @var string[]
     */
    const array LYRICS_FIELDS = [];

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
    const array ROW_FIELDS = [];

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
    const array LIST_FIELDS = [];

    /**
     * The fields edited as a list of related records.
     *
     * @var string[]
     */
    const array RELATION_FIELDS = [];

    /**
     * The relation lists in each card of the General section.
     *
     * @var array
     */
    const array RELATION_CARDS = [];

    /**
     * The most matches shown while searching a list.
     *
     * @var int
     */
    const int SEARCH_LIMIT = 8;

    /**
     * The season and day fields filled in from the first aired date.
     *
     * @var string[]
     */
    const array DATE_DERIVED_FIELDS = [];

    /**
     * The date the season and day fields are filled in from.
     *
     * @var string
     */
    const string DATE_FIELD = 'started_at';

    /**
     * The name fields edited together in the General section.
     *
     * @var string[]
     */
    const array NAME_FIELDS = [];

    /**
     * The fields edited as a long text.
     *
     * @var string[]
     */
    const array LONG_TEXT_FIELDS = [];

    /**
     * The translated attributes edited as a long text.
     *
     * @var string[]
     */
    const array LONG_TRANSLATED_ATTRIBUTES = ['synopsis', 'about', 'description'];

    /**
     * The list of links edited in the Links section.
     *
     * @var string
     */
    const string LINKS_FIELD = 'external_urls';

    /**
     * The fields that hold one entry picked by search.
     *
     * @var string[]
     */
    const array ENTRY_FIELDS = ['parent_id'];

    /**
     * The address each ID on another service follows in a link.
     *
     * @var array
     */
    const array SERVICE_LINKS = [];

    /**
     * The names of websites links often point to.
     *
     * @var array
     */
    const array LINK_NAMES = [];

    /**
     * The entry being edited.
     *
     * @var Model $entry
     */
    #[Locked]
    public Model $entry;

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
     * The section in view.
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
     * The values filled in from the search the new entry was suggested from.
     *
     * @var array $prefilled
     */
    #[Locked]
    public array $prefilled = [];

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
     * The item being typed into each list of names or links.
     *
     * @var array $newListItems
     */
    public array $newListItems = [];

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
     * The key of what a new entry belongs to.
     *
     * @var int|null $parentID
     */
    #[Locked]
    public ?int $parentID = null;

    /**
     * The number of the entry's children listed.
     *
     * @var int $childLimit
     */
    public int $childLimit = 50;

    /**
     * The entries that belong to the entry, each with a link to its own edit page.
     *
     * @return array The list's title, the link that adds one, and the children shown.
     */
    #[Computed]
    public function children(): array
    {
        return ['title' => '', 'newURL' => null, 'newLabel' => '', 'emptyText' => '', 'items' => [], 'hasMore' => false];
    }

    /**
     * List more of the entry's children.
     *
     * @return void
     */
    public function showMoreChildren(): void
    {
        $this->childLimit += 50;
        unset($this->children);
    }

    /**
     * Prepare the form for the entry.
     *
     * @param Model $entry
     *
     * @return void
     */
    protected function mountEntry(Model $entry): void
    {
        abort_unless($entry::isContributionEditableBy(auth()->user()), 403);

        $isTranslated = !empty($this->translatedAttributes($entry));

        if (!$entry->exists && $this->parentID === null) {
            $entry->forceFill($entry::contributionStartingValues());
        }

        $this->entry = $isTranslated ? $entry->load('translations') : $entry;
        $this->searches = array_fill_keys([...static::RELATION_FIELDS, ...static::ENTRY_FIELDS], '');
        $seenValues = [];

        foreach ($entry::contributionFields() as $field) {
            if ($field->location !== ContributionFieldLocation::Translation && !$field->isRowList() && $field->mediaCollection() === null) {
                $seenValues[$field->key] = $entry->contributionValue($field->key);
            }
        }

        $locales = $isTranslated
            ? $entry->translations->pluck('locale')
                ->push('en')
                ->unique()
                ->sortBy(fn (string $locale) => $locale === 'en' ? '' : ($this->languages[$locale] ?? $locale))
            : [];

        foreach ($locales as $locale) {
            $seenValues['translations'][$locale] = $this->translationValues($locale);
        }

        $this->seenValues = $seenValues;

        foreach ($this->keys() as $key) {
            data_set($this->values, $key, $this->formValue($key, data_get($seenValues, $key)));
        }

        $this->restoreDraft();

        $searchedName = trim((string) request()->query('name'));

        if (!$entry->exists && $searchedName !== '') {
            foreach ($this->prefilledValues(mb_substr($searchedName, 0, 255)) as $key => $value) {
                if (blank(data_get($this->values, $key))) {
                    data_set($this->values, $key, $value);
                    $this->prefilled[$key] = $value;
                }
            }
        }
    }

    /**
     * Whether the only changes are the untouched values filled in from a search.
     *
     * @return bool
     */
    private function isOnlyPrefilled(): bool
    {
        if (empty($this->prefilled) || array_diff($this->changedKeys, array_keys($this->prefilled)) !== []) {
            return false;
        }

        return array_all($this->prefilled, fn (string $value, string $key) => data_get($this->values, $key) === $value);
    }

    /**
     * The values a new entry starts with when it's suggested from a search.
     *
     * @param string $name
     *
     * @return array
     */
    protected function prefilledValues(string $name): array
    {
        foreach ([...static::NAME_FIELDS, 'original_title', 'translations.en.name'] as $key) {
            if (in_array($key, $this->keys(), true)) {
                return [$key => $name];
            }
        }

        return [];
    }

    /**
     * Keep the changes in the session so a reload doesn't lose them.
     *
     * @return void
     */
    public function dehydrate(): void
    {
        if ($this->isDraftFinished || ((empty($this->changedKeys) || $this->isOnlyPrefilled()) && empty($this->imageUploads) && blank($this->note) && blank($this->sourceURL))) {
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
            ...$this->lyricsDraft(),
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

        $this->restoreLyricsDraft($draft);
    }

    /**
     * The session key of the changes to the entry.
     *
     * @return string
     */
    protected function draftKey(): string
    {
        return Str::lower(class_basename($this->entry)) . '-edit-draft.' . ($this->entry->getKey() ?? 'new-' . $this->parentID);
    }

    /**
     * Give a new entry back the key of what it belongs to after each request.
     *
     * @return void
     */
    public function hydrate(): void
    {
        if (!$this->entry->exists && $this->parentID !== null) {
            $this->entry->setAttribute($this->entry::contributionParentKey(), $this->parentID);
        }
    }

    /**
     * The values a new entry of the parent starts with.
     *
     * @param Model $parent
     *
     * @return array
     */
    public static function newEntryValues(Model $parent): array
    {
        return [];
    }

    /**
     * Prepare the form for a new entry that belongs to the parent.
     *
     * @param Model $entry
     * @param Model $parent
     * @param array $values The suggested value of each field.
     *
     * @return void
     */
    protected function mountNewEntry(Model $entry, Model $parent, array $values): void
    {
        $this->parentID = $parent->getKey();
        $entry->setAttribute($entry::contributionParentKey(), $this->parentID);
        $this->mountEntry($entry);

        foreach (array_keys($values) as $key) {
            $locale = str_starts_with($key, 'translations.') ? explode('.', $key)[1] : null;

            if ($locale !== null && !array_key_exists($locale, $this->seenValues['translations'] ?? [])) {
                $this->seenValues['translations'][$locale] = $this->translationValues($locale);

                foreach ($this->seenValues['translations'][$locale] as $attribute => $value) {
                    $this->values['translations'][$locale][$attribute] = $this->formValue('translations.' . $locale . '.' . $attribute, $value);
                }
            }
        }

        foreach ($values as $key => $value) {
            if (data_get($this->values, $key) === '' || data_get($this->values, $key) === null) {
                data_set($this->values, $key, $this->formValue($key, $value));
            }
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

        foreach ($this->translatedAttributes() as $attribute) {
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
        if ($key === static::DATE_FIELD && !empty(static::DATE_DERIVED_FIELDS)) {
            $this->fillFromFirstAiredDate();
        }

        $this->resetErrorBag('values.' . $key);
        $changedValues = $this->changedValues();

        if (!array_key_exists($key, $changedValues)) {
            return;
        }

        try {
            app(ContributionService::class)->validateChangedValues($this->entry, $changedValues);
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
        if (in_array($key, static::ROW_FIELDS, true)) {
            unset($this->rowChanges[$key]);
            $this->cancelRowEdit($key);
            $this->closeReviewIfUnchanged();
            $this->refreshSummary();
            return;
        }

        if (in_array($key, static::IMAGE_FIELDS, true)) {
            $collection = $this->entry::contributionField($key)->mediaCollection();

            unset($this->imageOrders[$collection]);

            if ($key === 'media.' . $collection) {
                $this->releaseUploads($this->imageUploads[$collection] ?? []);
                unset($this->imageUploads[$collection], $this->imageRemovals[$collection], $this->imageEdits[$collection]);
                $this->cancelImageEdit();
            }

            $this->closeReviewIfUnchanged();
            $this->refreshSummary();
            return;
        }

        if (in_array($key, static::LYRICS_FIELDS, true)) {
            $this->forgetLyricsChanges();
            $this->closeReviewIfUnchanged();
            $this->refreshSummary();
            return;
        }

        if (!in_array($key, $this->keys(), true)) {
            return;
        }

        $keys = $key === static::DATE_FIELD ? [$key, ...static::DATE_DERIVED_FIELDS] : [$key];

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
        $this->releaseUploads(array_merge(...array_values($this->imageUploads)));
        $this->imageUploads = [];
        $this->imageRemovals = [];
        $this->imageEdits = [];
        $this->imageOrders = [];
        $this->cancelImageEdit();
        $this->forgetLyricsChanges();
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

        if (!in_array($link, $this->values[static::LINKS_FIELD], true)) {
            $this->values[static::LINKS_FIELD][] = $link;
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
        unset($this->values[static::LINKS_FIELD][$index]);
        $this->values[static::LINKS_FIELD] = array_values($this->values[static::LINKS_FIELD]);
    }

    /**
     * Add the item being typed to a list of names or links.
     *
     * @param string $key
     *
     * @return void
     * @throws ValidationException
     */
    public function addListItem(string $key): void
    {
        if (!in_array($key, static::LIST_FIELDS, true)) {
            return;
        }

        $item = trim((string) ($this->newListItems[$key] ?? ''));

        Validator::make(['newListItems' => [$key => $item]], [
            'newListItems.' . $key => str_ends_with($key, '_urls') ? ['required', 'url:http,https', 'max:2048'] : ['required', 'string', 'max:280'],
        ], [], ['newListItems.' . $key => str_ends_with($key, '_urls') ? __('link') : __('name')])->validate();

        if (!in_array($item, $this->values[$key], true)) {
            $this->values[$key][] = $item;
        }

        $this->newListItems[$key] = '';
    }

    /**
     * Remove an item from a list of names or links.
     *
     * @param string $key
     * @param int    $index
     *
     * @return void
     */
    public function removeListItem(string $key, int $index): void
    {
        if (!in_array($key, static::LIST_FIELDS, true)) {
            return;
        }

        unset($this->values[$key][$index]);
        $this->values[$key] = array_values($this->values[$key]);
    }

    /**
     * The name of a link's website.
     *
     * @param string $link
     *
     * @return string
     */
    public function linkName(string $link): string
    {
        $host = preg_replace('/^www\./', '', (string) parse_url($link, PHP_URL_HOST));

        foreach (static::LINK_NAMES as $domain => $name) {
            if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                return $name;
            }
        }

        return __('Website');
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
        if (!in_array($key, static::RELATION_FIELDS, true)) {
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
        $name = $this->entry::contributionField('tags')->normalizeEntry($this->searches['tags']);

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
        if (!in_array($key, static::RELATION_FIELDS, true)) {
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

        $field = $this->entry::contributionField($key);
        $currentRow = $field->findRow($this->entry, $entry);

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
        if (!in_array($key, static::ROW_FIELDS, true)) {
            return;
        }

        $field = $this->entry::contributionField($key);
        $entry = $this->rowChanges[$key]['added'][$identity] ?? $field->findRow($this->entry, (array) json_decode($identity, true));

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

        $field = $this->entry::contributionField($key);
        $newIdentity = $field->entryIdentity($entry);
        $currentRow = $field->findRow($this->entry, $entry);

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
        if (!in_array($key, static::ROW_FIELDS, true)) {
            return;
        }

        $currentRow = $this->entry::contributionField($key)->findRow($this->entry, (array) json_decode($identity, true));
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
        if (in_array($key, static::ROW_FIELDS, true)) {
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
        if (!in_array($key, static::ROW_FIELDS, true)) {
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

            if ($draft['related_type'] === $this->entry->getMorphClass() && (int) $draft['related_id'] === $this->entry->id) {
                $this->addError('values.' . $key, match (true) {
                    $this->entry instanceof Anime => __('An anime can’t be related to itself.'),
                    $this->entry instanceof LiveAction => __('A live action can’t be related to itself.'),
                    default => __('A manga can’t be related to itself.'),
                });
                return null;
            }
        }

        if ($key === 'videos' && YouTubeEmbed::videoID((string) ($draft['url'] ?? '')) === null) {
            $this->addError('values.' . $key, __('Paste a link to a YouTube video.'));
            return null;
        }

        if ($key === 'artists' && blank($draft['person_id'] ?? null) && blank($draft['character_id'] ?? null)) {
            $this->addError('values.' . $key, __('Pick a person, a character, or both.'));
            return null;
        }

        $entry = $this->entry::contributionField($key)->normalizeEntry($draft);

        try {
            app(ContributionService::class)->validateValues($this->entry, [$key => [$entry]]);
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
        $identity = $this->entry::contributionField($key)->entryIdentity($entry);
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
    protected function refreshSummary(): void
    {
        unset($this->changedKeys, $this->sectionStates, $this->changeCount);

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
        unset($this->newImages[$collection]);

        if (!$value instanceof TemporaryUploadedFile) {
            return;
        }

        if (!in_array($collection, static::IMAGE_COLLECTIONS, true)) {
            EditImageUploads::deleteFile($value);
            return;
        }

        $this->resetErrorBag(['values.media.' . $collection, 'newImages.' . $collection]);
        $validator = Validator::make(['image' => $value], [
            'image' => ['required', 'image', 'mimes:jpeg,png,webp,avif,gif', 'max:5120'],
        ], [], ['image' => __('image')]);

        if ($validator->fails()) {
            $this->addError('values.media.' . $collection, $validator->errors()->first('image'));
            EditImageUploads::deleteFile($value);
            return;
        }

        $isSingle = $this->entry::contributionField('media.' . $collection)->isSingleImage();

        if (!$isSingle && count($this->imageUploads[$collection] ?? []) >= static::UPLOAD_LIMIT) {
            $this->addError('values.media.' . $collection, __('You can upload up to :count images at a time.', ['count' => static::UPLOAD_LIMIT]));
            EditImageUploads::deleteFile($value);
            return;
        }

        if (!EditImageUploads::hold(auth()->user(), $value)) {
            $this->addError('values.media.' . $collection, __('You can keep up to :count uploaded images at a time. Send your changes or remove an image first.', ['count' => EditImageUploads::cap(auth()->user())]));
            EditImageUploads::deleteFile($value);
            return;
        }

        if ($isSingle) {
            $this->releaseUploads($this->imageUploads[$collection] ?? []);
        }

        $this->imageUploads[$collection] = $isSingle ? [$value] : [...($this->imageUploads[$collection] ?? []), $value];
    }

    /**
     * Delete uploaded images and stop holding them for the user.
     *
     * @param array $uploads
     *
     * @return void
     */
    private function releaseUploads(array $uploads): void
    {
        foreach ($uploads as $upload) {
            if ($upload instanceof TemporaryUploadedFile) {
                EditImageUploads::release(auth()->user(), $upload);
            }
        }
    }

    /**
     * Drop an uploaded image before it's submitted.
     *
     * @param string $collection
     * @param int    $index
     *
     * @return void
     */
    public function removeUploadedImage(string $collection, int $index): void
    {
        $this->releaseUploads([$this->imageUploads[$collection][$index] ?? null]);
        $this->resetErrorBag(['values.media.' . $collection, 'newImages.' . $collection]);
        unset($this->imageUploads[$collection][$index]);
        $this->imageUploads[$collection] = array_values($this->imageUploads[$collection] ?? []);
        $this->imageUploads = array_filter($this->imageUploads);
        $this->closeReviewIfUnchanged();
        $this->refreshSummary();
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
        if (in_array($collection, static::IMAGE_COLLECTIONS, true) && in_array($uuid, array_column($this->entry->contributionValue('media.' . $collection), 'uuid'), true)) {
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

        foreach (static::IMAGE_COLLECTIONS as $collection) {
            $order = $this->imageOrders[$collection] ?? [];
            $images[$collection] = $this->entry->media()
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
        $current = collect($this->entry::contributionField($key)->normalize($this->entry->contributionValue($key)))->firstWhere('uuid', $uuid);

        if ($current === null) {
            $this->cancelImageEdit();
            return;
        }

        $edited = $this->entry::contributionField($key)->normalizeEntry(array_merge($current, $this->imageDraft, ['uuid' => $uuid]));

        try {
            app(ContributionService::class)->validateValues($this->entry, [$key => [$edited]]);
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

        if (!in_array($collection, static::IMAGE_COLLECTIONS, true)) {
            return;
        }

        $currentOrder = $this->entry->contributionValue('media.' . $collection . '_order');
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

        foreach (static::IMAGE_COLLECTIONS as $collection) {
            $key = 'media.' . $collection;
            $field = $this->entry::contributionField($key);
            $currentImages = $field->keyByIdentity($this->entry->contributionValue($key));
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

                $media = $this->entry->addMedia($upload->getRealPath())
                    ->preservingOriginal()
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
            $currentOrder = $this->entry->contributionValue('media.' . $collection . '_order');

            if ($order !== $currentOrder) {
                $changedValues['media.' . $collection . '_order'] = [$currentOrder, $order];
            }
        }

        return $changedValues;
    }

    /**
     * The changed synced lyrics with the entries seen and the entries they're getting.
     *
     * @param array $stagedRecords The lyrics staged on the entry.
     * @param bool  $isStaging
     *
     * @return array
     */
    protected function lyricsChangedValues(array &$stagedRecords = [], bool $isStaging = false): array
    {
        return [];
    }

    /**
     * Each synced lyrics change as the review lists it.
     *
     * @param ContributionService $contributionService
     * @param EloquentCollection  $contributorLocks
     *
     * @return array
     */
    protected function lyricsReviewChanges(ContributionService $contributionService, EloquentCollection $contributorLocks): array
    {
        return [];
    }

    /**
     * Drop the synced lyrics changes and their uploads.
     *
     * @return void
     */
    protected function forgetLyricsChanges(): void
    {
    }

    /**
     * The synced lyrics changes kept in the draft.
     *
     * @return array
     */
    protected function lyricsDraft(): array
    {
        return [];
    }

    /**
     * Put back the synced lyrics changes kept in the draft.
     *
     * @param array $draft
     *
     * @return void
     */
    protected function restoreLyricsDraft(array $draft): void
    {
    }

    /**
     * Close the review once nothing is left to review.
     *
     * @return void
     */
    protected function closeReviewIfUnchanged(): void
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
        if (!in_array($key, static::RELATION_FIELDS, true)) {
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
            $contributionService->validateChangedValues($this->entry, array_diff_key($changedValues, array_flip([...static::IMAGE_FIELDS, ...static::LYRICS_FIELDS])));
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
        $stagedRecords = [];
        $isSubmitted = false;

        try {
            $changedValues = [
                ...array_diff_key($this->changedValues(), array_flip([...static::IMAGE_FIELDS, ...static::LYRICS_FIELDS])),
                ...$this->imageChangedValues($stagedMedia, true),
                ...$this->lyricsChangedValues($stagedRecords, true),
            ];
            $contribution = $this->entry->exists
                ? $contributionService->submit($this->entry, $changedValues, $user, trim($this->note) ?: null, trim($this->sourceURL) ?: null)
                : $contributionService->submitCreate($this->entry, $changedValues, $user, trim($this->note) ?: null, trim($this->sourceURL) ?: null);
            $isSubmitted = true;
            $this->releaseUploads(array_merge(...array_values($this->imageUploads)));
            $this->forgetLyricsChanges();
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
                    'x' => ContributionFormatter::describe($this->entry, $key, $currentValue) ?? __('None'),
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

                foreach ($stagedRecords as $record) {
                    $record->forceDelete();
                }
            }
        }

        if ($contribution === null) {
            $this->isReviewing = false;
            return;
        }

        if (!$this->entry->exists) {
            $this->isDraftFinished = true;

            if ($contribution->status->is(ContributionStatus::Applied)) {
                session()->forget($this->draftKey());
                session()->flash('success', __('It was added.'));
                $this->entry = $contribution->model;
                $this->redirect($this->detailsURL(), navigate: true);
                return;
            }

            session()->flash('success', __('It was sent for review. You can follow it in Your Contributions.'));
            $this->redirect($this->parentURL(), navigate: true);
            return;
        }

        session()->flash('success', match ($contribution->status->value) {
            ContributionStatus::Applied => __('Your changes were saved.'),
            ContributionStatus::Pending => __('Your changes were sent for review.'),
            default => __('Some of your changes are live, and the rest were sent for review.'),
        });

        $this->isDraftFinished = true;
        $this->redirect($this->detailsURL(), navigate: true);
    }

    /**
     * The entries already on Kurozora named like the new entry.
     *
     * @return array
     */
    #[Computed]
    public function possibleDuplicates(): array
    {
        if ($this->entry->exists || $this->parentID !== null) {
            return [];
        }

        $names = collect([
            $this->values['original_title'] ?? null,
            $this->values['name'] ?? null,
            $this->values['original_name'] ?? null,
            $this->values['japanese_name'] ?? null,
            ...collect($this->values['translations'] ?? [])->flatMap(fn (array $translation) => [$translation['title'] ?? null, $translation['name'] ?? null])->all(),
            ...(array) ($this->values['synonym_titles'] ?? []),
            ...(array) ($this->values['alternative_names'] ?? []),
            ...(array) ($this->values['nicknames'] ?? []),
        ])
            ->filter(fn (mixed $name) => is_string($name) && trim($name) !== '')
            ->map(fn (string $name) => trim($name))
            ->unique()
            ->values()
            ->all();
        $firstName = trim((string) ($this->values['first_name'] ?? ''));
        $lastName = trim((string) ($this->values['last_name'] ?? ''));

        if (empty($names) && $firstName === '') {
            return [];
        }

        $nameAttribute = in_array('name', $this->translatedAttributes($this->entry), true) ? 'name' : 'title';

        return $this->entry->newQueryWithoutScopes()
            ->whereNull('deleted_at')
            ->with(EntryPresentation::eagerLoads($this->entry))
            ->where(function ($query) use ($names, $firstName, $lastName, $nameAttribute) {
                if ($this->entry instanceof Person) {
                    $query->where(fn ($query) => $query->where('first_name', '=', $firstName)->where('last_name', '=', $lastName))
                        ->orWhere(fn ($query) => $query->where('first_name', '=', $lastName)->where('last_name', '=', $firstName));
                    return;
                }

                if (!empty($this->translatedAttributes($this->entry))) {
                    $query->whereHas('translations', fn ($query) => $query->whereIn($nameAttribute, $names));
                }

                foreach (['original_title', 'name', 'original_name'] as $column) {
                    if (array_key_exists($column, $this->fields())) {
                        $query->orWhereIn($column, $names);
                    }
                }
            })
            ->limit(5)
            ->get()
            ->map(fn (Model $entry) => EntryPresentation::pickerRow($entry) + ['url' => match (true) {
                $entry instanceof Anime => route('anime.details', $entry),
                $entry instanceof Manga, $entry instanceof LiveAction => $entry->schemaUrl(),
                $entry instanceof Game => route('games.details', $entry),
                $entry instanceof Person => route('people.details', $entry),
                $entry instanceof Character => route('characters.details', $entry),
                $entry instanceof Studio => route('studios.details', $entry),
                default => null,
            }])
            ->all();
    }

    /**
     * The address of the page of what a new entry belongs to.
     *
     * @return string
     */
    protected function parentURL(): string
    {
        return route('profile.settings.contributions.yours');
    }

    /**
     * The address of the entry's page once the changes are submitted.
     *
     * @return string
     */
    abstract protected function detailsURL(): string;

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
        $states = array_fill_keys(array_keys(static::SECTIONS), ['changes' => 0, 'hasError' => false]);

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
        $changedValues = array_diff_key($this->changedValues(), array_flip([...static::ROW_FIELDS, ...static::IMAGE_FIELDS, ...static::LYRICS_FIELDS]));
        $listValues = array_intersect_key($changedValues, array_flip(static::RELATION_FIELDS));
        $changedValues = array_diff_key($changedValues, $listValues);
        $formatter = ContributionFormatter::forFields($this->entry, array_map(
            fn (array $value) => array_values(array_filter($value, fn (mixed $item) => $item !== null)),
            $changedValues,
        ));

        $user = auth()->user();
        $contributionService = app(ContributionService::class);
        $contributorLocks = $contributionService->contributorLocks($this->entry);
        $reviewChanges = [];

        foreach ($changedValues as $key => [$oldValue, $newValue]) {
            $risk = $this->entry::contributionField($key)->riskFor($oldValue, $newValue);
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
            $field = $this->entry::contributionField($key);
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

        foreach (static::ROW_FIELDS as $key) {
            $removedRows = $this->rowChanges[$key]['removed'] ?? [];
            $addedRows = $this->rowChanges[$key]['added'] ?? [];

            if (empty($removedRows) && empty($addedRows)) {
                continue;
            }

            $field = $this->entry::contributionField($key);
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
            $field = $this->entry::contributionField($key);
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
                $reviewChanges[] = $imageChange('upload-' . $index, __('Added to :x', ['x' => $field->name]), [], [$upload->temporaryUrl()], 'removeUploadedImage(' . Js::from($collection) . ', ' . $index . ')');
            }
        }

        array_push($reviewChanges, ...$this->lyricsReviewChanges($contributionService, $contributorLocks));

        // A new entry goes live or waits as a whole.
        if (!$this->entry->exists && $user !== null && !empty($reviewChanges)) {
            $risk = max(ContributionRisk::Medium, ...array_column($reviewChanges, 'risk'));
            $goesLive = $contributionService->goesLive('', $risk, $user, collect());
            $reviewChanges = array_map(fn (array $change) => ['goesLive' => $goesLive, 'risk' => $risk] + $change, $reviewChanges);
        }

        return $reviewChanges;
    }

    /**
     * Whether the form adds a new entry.
     *
     * @return bool
     */
    #[Computed]
    public function isNew(): bool
    {
        return !$this->entry->exists;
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

        // A new entry waits as a whole.
        if ($user === null || $user->can('edit-catalog') || !$this->entry->exists) {
            return [];
        }

        $contributionService = app(ContributionService::class);
        $contributorLocks = $contributionService->contributorLocks($this->entry);
        $keys = [...$this->keys(), ...static::ROW_FIELDS, ...static::IMAGE_FIELDS, ...static::LYRICS_FIELDS];
        $waitingKeys = array_values(array_filter($keys, fn (string $key) => !$contributionService->goesLive($key, $this->entry::contributionField($key)->risk, $user, $contributorLocks)));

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
     * The names of the sections.
     *
     * @return array
     */
    #[Computed]
    abstract public function sectionNames(): array;

    /**
     * The heading of the long text fields.
     *
     * @return string
     */
    public function longTextHeading(): string
    {
        return __('Biography');
    }

    /**
     * The heading of the translated name and text.
     *
     * @return string
     */
    public function translationsHeading(): string
    {
        return __('Name & Biography');
    }

    /**
     * The inputs filling in a new row of each row list.
     *
     * @return array
     */
    #[Computed]
    public function rowInputs(): array
    {
        $languages = Language::names();

        return [
            'relations' => [
                'relation_id' => ['kind' => 'select', 'label' => __('Relation'), 'options' => MediaRelationType::names(), 'isRequired' => true],
                'related' => ['kind' => 'search', 'label' => __('Title'), 'isRequired' => true],
            ],
            'cast' => [
                'character_id' => ['kind' => 'search', 'label' => __('Character'), 'isRequired' => true],
                'person_id' => ['kind' => 'search', 'label' => __('Voice Actor')],
                'language_id' => ['kind' => 'select', 'label' => __('Language'), 'options' => $languages],
                'cast_role_id' => ['kind' => 'select', 'label' => __('Role'), 'options' => CastRole::names(), 'isRequired' => true],
            ],
            'artists' => [
                'person_id' => ['kind' => 'search', 'label' => __('Person')],
                'character_id' => ['kind' => 'search', 'label' => __('As Character')],
                'language_id' => ['kind' => 'select', 'label' => __('Language'), 'options' => $languages],
                'position' => ['kind' => 'number', 'label' => __('Order')],
            ],
            'staff' => [
                'person_id' => ['kind' => 'search', 'label' => __('Person'), 'isRequired' => true],
                'staff_role_id' => ['kind' => 'select', 'label' => __('Role'), 'options' => StaffRole::names(), 'isRequired' => true],
            ],
            'songs' => [
                'song_id' => ['kind' => 'search', 'label' => __('Song'), 'isRequired' => true, 'isSquare' => true],
                'type' => ['kind' => 'select', 'label' => __('Type'), 'options' => SongType::asSelectArray(), 'isRequired' => true],
                'position' => ['kind' => 'number', 'label' => __('Number')],
                'episodes' => ['kind' => 'text', 'label' => __('Episodes')],
            ],
            'platforms' => [
                'platform_id' => ['kind' => 'select', 'label' => __('Platform'), 'options' => Platform::withoutGlobalScopes()->whereNull('deleted_at')->with('translation')->get()->mapWithKeys(fn (Platform $platform) => [$platform->id => $platform->name ?: $platform->original_name])->sort()->all(), 'isRequired' => true],
                'region' => ['kind' => 'select', 'label' => __('Region'), 'options' => array_combine(MediaPlatform::REGIONS, array_map(fn (string $region) => __($region), MediaPlatform::REGIONS))],
                'release_status' => ['kind' => 'text', 'label' => __('Release Status')],
                'released_at' => ['kind' => 'date', 'label' => __('Release Date')],
            ],
            'game_modes' => [
                'game_mode' => ['kind' => 'select', 'label' => __('Game Mode'), 'options' => GameMode::asSelectArray(), 'isRequired' => true],
            ],
            'player_perspectives' => [
                'player_perspective' => ['kind' => 'select', 'label' => __('Player Perspective'), 'options' => PlayerPerspective::asSelectArray(), 'isRequired' => true],
            ],
            'videos' => [
                'url' => ['kind' => 'text', 'label' => __('YouTube Link'), 'isRequired' => true],
                'type' => ['kind' => 'select', 'label' => __('Type'), 'options' => Arr::only(VideoType::asSelectArray(), VideoType::officialValues()), 'isRequired' => true],
                'language_id' => ['kind' => 'select', 'label' => __('Language'), 'options' => $languages],
                'is_sub' => ['kind' => 'checkbox', 'label' => __('Subtitled')],
                'is_dub' => ['kind' => 'checkbox', 'label' => __('Dubbed')],
            ],
            'watch_links' => [
                'provider_id' => ['kind' => 'select', 'label' => __('Service'), 'options' => in_array('watch_links', static::ROW_FIELDS, true) ? Provider::orderBy('original_name')->pluck('original_name', 'id')->all() : [], 'isRequired' => true],
                'url' => ['kind' => 'text', 'label' => __('Link'), 'isRequired' => true],
                'countries' => ['kind' => 'text', 'label' => __('Countries')],
            ],
            'publications' => [
                'studio_id' => ['kind' => 'search', 'label' => __('Publisher'), 'isRequired' => true, 'isRound' => true],
                'language_id' => ['kind' => 'select', 'label' => __('Language'), 'options' => $languages, 'isRequired' => true],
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
                $rowMatches[$column] = $this->searchRecords($column, $search);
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

        $field = $this->entry::contributionField($key);
        $total = $field->rowQuery($this->entry)->count();
        $lastPage = max(1, (int) ceil($total / static::ROWS_PER_PAGE));
        $page = min($this->rowPages[$key] ?? 1, $lastPage);
        $entries = $field->rowQuery($this->entry)
            ->offset(($page - 1) * static::ROWS_PER_PAGE)
            ->limit(static::ROWS_PER_PAGE)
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
     * @param string $search
     *
     * @return array Each record's name, detail line and picture by the value it fills in.
     */
    private function searchRecords(string $column, string $search): array
    {
        [$withImages, $firstImage, $titleDetail] = EntryPresentation::callables();

        return match ($column) {
            'related' => collect(Anime::RELATED_TYPES)
                ->flatMap(fn (string $type) => EntryPresentation::whereNameMatches($type::query(), $search, ['original_title'], ['title'])
                    ->with(['translation', ...$withImages(MediaCollection::Poster)])
                    ->limit(4)
                    ->get()
                    ->reject(fn (Model $title) => $title->is($this->entry))
                    ->mapWithKeys(fn (Model $title) => [$type . ':' . $title->getKey() => [
                        'label' => $title->title,
                        'detail' => $titleDetail($title),
                        'image' => $firstImage($title, MediaCollection::Poster, 'anime_poster'),
                    ]]))
                ->all(),
            'person_id' => EntryPresentation::whereNameMatches(Person::query(), $search, EntryPresentation::PERSON_NAMES)
                ->with($withImages(MediaCollection::Profile))
                ->limit(static::SEARCH_LIMIT)
                ->get(['id', 'first_name', 'last_name', 'family_name', 'given_name'])
                ->mapWithKeys(fn (Person $person) => [(string) $person->id => [
                    'label' => $person->full_name,
                    'detail' => trim($person->family_name . $person->given_name) ?: null,
                    'image' => $firstImage($person, MediaCollection::Profile, 'person_poster'),
                ]])
                ->all(),
            'character_id' => $this->characterRecords(EntryPresentation::whereNameMatches(Character::query(), $search, [], ['name'])
                ->with(['translation', ...$withImages(MediaCollection::Profile)])
                ->limit(static::SEARCH_LIMIT)
                ->get()),
            'song_id' => EntryPresentation::whereNameMatches(Song::query(), $search, ['original_title'], ['title'])
                ->with(['translation', ...$withImages(MediaCollection::Artwork)])
                ->limit(static::SEARCH_LIMIT)
                ->get()
                ->mapWithKeys(fn (Song $song) => [(string) $song->id => [
                    'label' => $song->title,
                    'detail' => $song->artist ?: null,
                    'image' => $firstImage($song, MediaCollection::Artwork, 'music_album'),
                    'musicID' => $song->am_id,
                ]])
                ->all(),
            'studio_id' => EntryPresentation::whereNameMatches(Studio::query(), $search, ['name', 'japanese_name'])
                ->with($withImages(MediaCollection::Profile))
                ->limit(static::SEARCH_LIMIT)
                ->get()
                ->mapWithKeys(fn (Studio $studio) => [(string) $studio->id => [
                    'label' => $studio->name,
                    'detail' => $studio->japanese_name ?: null,
                    'image' => $firstImage($studio, MediaCollection::Profile, 'studio_profile'),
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
        $titleModel = $this->entry instanceof Episode || $this->entry instanceof Song ? new Anime : $this->entry;
        $firstTitleIDs = MediaCast::query()
            ->join(Casting::TABLE_NAME, Casting::TABLE_NAME . '.id', '=', MediaCast::TABLE_NAME . '.casting_id')
            ->whereIn(Casting::TABLE_NAME . '.character_id', $characters->modelKeys())
            ->where(MediaCast::TABLE_NAME . '.model_type', '=', $titleModel->getMorphClass())
            ->groupBy(Casting::TABLE_NAME . '.character_id')
            ->selectRaw(Casting::TABLE_NAME . '.character_id, MIN(' . MediaCast::TABLE_NAME . '.model_id) AS model_id')
            ->pluck('model_id', 'character_id');
        $titles = $titleModel->newQueryWithoutScopes()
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
            'languages' => __('Languages'),
            'companies' => __('Companies'),
            'franchises' => __('Franchises & Engines'),
            'franchise' => __('Franchises'),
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
        if (empty($this->translatedAttributes())) {
            return [];
        }

        $savedLocales = $this->entry->loadMissing('translations')->translations->pluck('locale')->all();

        return array_values(array_filter(
            array_keys($this->seenValues['translations'] ?? []),
            fn (string $locale) => $locale !== 'en' && !in_array($locale, $savedLocales, true),
        ));
    }

    /**
     * The placeholder of each field.
     *
     * @return array
     */
    #[Computed]
    public function placeholders(): array
    {
        $placeholders = $this->listPlaceholders() + $this->translationPlaceholders() + array_map(fn (ContributionField $field) => $field->name, $this->fields);

        foreach ($placeholders as $key => $placeholder) {
            if (str_contains($key, '*')) {
                continue;
            }

            $savedValue = $this->formValue($key, data_get($this->seenValues, $key));

            if (is_scalar($savedValue) && !is_bool($savedValue) && trim((string) $savedValue) !== '') {
                $placeholders[$key] = (string) $savedValue;
            }
        }

        return $placeholders;
    }

    /**
     * The placeholder of the input that adds to each list.
     *
     * @return array
     */
    protected function listPlaceholders(): array
    {
        return [];
    }

    /**
     * The form's sections with their cards and fields, in page order.
     *
     * @return array
     */
    public function formLayout(): array
    {
        $view = $this->render()->name();
        $sections = [];

        foreach ($this->sectionNames() as $sectionKey => $sectionName) {
            $cards = match ($view) {
                'livewire.edit.media-form' => $this->mediaCards($sectionKey),
                'livewire.edit.profile-form' => $this->profileCards($sectionKey),
                default => $this->entryCards($sectionKey),
            };
            $cards = array_values(array_filter($cards, fn (array $card) => !empty($card['fields'])));

            if (!empty($cards)) {
                $sections[] = ['key' => $sectionKey, 'name' => $sectionName, 'cards' => $cards];
            }
        }

        return $sections;
    }

    /**
     * How each field shows on the form.
     *
     * @return array
     */
    public function fieldFacts(): array
    {
        $fields = $this->fields();
        $options = $this->options();
        $rowInputs = $this->rowInputs();
        $layout = $this->formLayout();
        $kinds = $this->fieldKinds(collect($layout)->pluck('cards')->flatten(1)->pluck('fields')->flatten()->all());
        $facts = [];

        foreach ($layout as $section) {
            foreach ($section['cards'] as $card) {
                foreach ($card['fields'] as $key) {
                    $facts[$key] = [
                        'kind' => $kinds[$key],
                        'section' => $section['key'],
                        'sectionName' => $section['name'],
                        'card' => $card['key'],
                        'cardName' => $card['name'],
                        'isRequired' => $fields[$key]->isRequired($this->entry),
                        'choices' => isset($options[$key]) ? $this->choiceList($options[$key]) : null,
                        'prefix' => static::SERVICE_LINKS[$key] ?? ($key === 'slug' && method_exists($this, 'slugPrefix') ? $this->slugPrefix() : null),
                        'source' => $this->fieldSource($key),
                        'columns' => isset($rowInputs[$key]) ? $this->columnFacts($rowInputs[$key]) : null,
                    ];
                }
            }
        }

        return $facts;
    }

    /**
     * The records a field or a column of a row list can pick from.
     *
     * @param string      $key
     * @param string|null $column
     * @param string      $search
     *
     * @return array
     */
    public function pickerMatches(string $key, ?string $column, string $search): array
    {
        $search = trim($search);

        if ($search === '') {
            return [];
        }

        $records = match (true) {
            $column !== null => $this->searchRecords($column, $search),
            in_array($key, ['duplicate_of', 'keeper_id'], true) => EntryPresentation::entryMatches($this->entry, $search, static::SEARCH_LIMIT),
            in_array($key, static::ENTRY_FIELDS, true) => $this->entryFieldMatches($key, $search),
            $key === 'anime_id' => EntryPresentation::titleMatches(Anime::class, $search, [], static::SEARCH_LIMIT),
            in_array($key, static::RELATION_FIELDS, true) => (function () use ($key, $search) {
                $this->searches[$key] = $search;
                $this->values[$key] = [];

                return array_map(fn (string $name) => ['label' => $name], $this->listMatches()[$key] ?? []);
            })(),
            default => [],
        };

        return collect($records)
            ->map(fn (array $record, int|string $value) => [
                'value' => $value,
                'name' => (string) $record['label'],
                'detail' => $record['detail'] ?? null,
                'imageURL' => $record['image'] ?? null,
            ])
            ->values()
            ->all();
    }

    /**
     * The entries a field holding one entry can pick.
     *
     * @param string $key
     * @param string $search
     *
     * @return array Each entry's name, detail line and picture by ID.
     */
    protected function entryFieldMatches(string $key, string $search): array
    {
        return EntryPresentation::titleMatches($this->entry::class, $search, [$this->entry->getKey()], static::SEARCH_LIMIT);
    }

    /**
     * The cards of a section on the title form.
     *
     * @param string $sectionKey
     *
     * @return array
     */
    protected function mediaCards(string $sectionKey): array
    {
        $keys = static::SECTIONS[$sectionKey] ?? [];

        return match ($sectionKey) {
            'general' => [
                $this->translationCard(__('Title & Description')),
                $this->card('other-titles', __('Other Titles'), array_intersect(['original_title', 'synonym_titles'], $keys)),
                $this->card('details', __('Details'), $this->detailKeys()),
                $this->card('parent', isset($this->fields()['parent_id']) ? $this->fields()['parent_id']->name : null, array_intersect(['parent_id'], $keys)),
                ...collect($this->entry->exists ? static::RELATION_CARDS : [])
                    ->map(fn (array $cardKeys, string $cardKey) => $this->card($cardKey, $this->relationCardNames()[$cardKey] ?? null, $cardKeys))
                    ->values()
                    ->all(),
            ],
            'gameplay', 'publishers', 'related', 'people', 'songs', 'videos', 'watch' => array_map(fn (string $key) => $this->card($key, $this->fields()[$key]->name, [$key]), $keys),
            'images' => $this->imageCards($keys),
            default => [$this->card($sectionKey, null, $keys)],
        };
    }

    /**
     * The cards of a section on the person and character form.
     *
     * @param string $sectionKey
     *
     * @return array
     */
    protected function profileCards(string $sectionKey): array
    {
        $keys = static::SECTIONS[$sectionKey] ?? [];
        $linkLists = array_values(array_filter(static::LIST_FIELDS, fn (string $key) => str_ends_with($key, '_urls')));
        $nameLists = array_values(array_diff(static::LIST_FIELDS, $linkLists));

        return match ($sectionKey) {
            'general' => [
                $this->translationCard($this->translationsHeading()),
                $this->card('names', empty(static::NAME_FIELDS) ? __('Other Names') : __('Name'), [...static::NAME_FIELDS, ...$nameLists]),
                $this->card('biography', $this->longTextHeading(), static::LONG_TEXT_FIELDS),
                $this->card('details', __('Details'), $this->detailKeys()),
                ...array_map(fn (string $key) => $this->card($key, $this->fields()[$key]->name, [$key]), array_values(array_intersect(static::ENTRY_FIELDS, $keys))),
            ],
            'links' => [
                $this->card('slug', null, array_intersect(['slug'], $keys)),
                ...array_map(fn (string $key) => $this->card($key, null, [$key]), $linkLists),
            ],
            'images' => $this->imageCards($keys),
            default => [$this->card($sectionKey, null, $keys)],
        };
    }

    /**
     * The cards of a section on the season and episode form.
     *
     * @param string $sectionKey
     *
     * @return array
     */
    protected function entryCards(string $sectionKey): array
    {
        $keys = static::SECTIONS[$sectionKey] ?? [];

        return match ($sectionKey) {
            'general' => [
                $this->translationCard(__('Title & Description')),
                $this->card('details', __('Details'), $keys),
            ],
            'people', 'videos' => array_map(fn (string $key) => $this->card($key, $this->fields()[$key]->name, [$key]), $keys),
            'images' => $this->imageCards($keys),
            default => [$this->card($sectionKey, null, $keys)],
        };
    }

    /**
     * The card holding the entry's translated fields.
     *
     * @param string $name
     *
     * @return array
     */
    protected function translationCard(string $name): array
    {
        return $this->card('translations', $name, array_map(fn (string $attribute) => 'translations.*.' . $attribute, $this->translatedAttributes($this->entry)));
    }

    /**
     * A card per image collection with its order.
     *
     * @param string[] $keys
     *
     * @return array
     */
    protected function imageCards(array $keys): array
    {
        return array_map(
            fn (string $key) => $this->card($key, $this->fields()[$key]->name, array_intersect([$key, $key . '_order'], $keys)),
            array_values(array_filter($keys, fn (string $key) => !str_ends_with($key, '_order')))
        );
    }

    /**
     * A card with the given fields the entry has.
     *
     * @param string      $key
     * @param string|null $name
     * @param string[]    $fieldKeys
     *
     * @return array
     */
    protected function card(string $key, ?string $name, array $fieldKeys): array
    {
        return [
            'key' => $key,
            'name' => $name,
            'fields' => array_values(array_filter($fieldKeys, fn (string $fieldKey) => array_key_exists($fieldKey, $this->fields()))),
        ];
    }

    /**
     * The kind of input each field uses.
     *
     * @param string[] $keys
     *
     * @return array
     */
    protected function fieldKinds(array $keys): array
    {
        $fields = $this->fields();
        $choiceKeys = array_keys($this->options());
        $keySets = [
            'color' => $this->colorKeys(),
            'switch' => $this->booleanKeys(),
            'date' => $this->dateKeys(),
            'dateTime' => $this->dateTimeKeys(),
            'time' => $this->timeKeys(),
            'decimal' => $this->decimalKeys(),
            'number' => $this->numericKeys(),
        ];
        $kinds = [];

        foreach ($keys as $key) {
            $field = $fields[$key];
            $kinds[$key] = match (true) {
                $field->isImageList() => 'images',
                in_array($key, static::LYRICS_FIELDS, true) => 'syncedLyrics',
                str_ends_with($key, '_order') && in_array($key, static::IMAGE_FIELDS, true) => 'imageOrder',
                $field->isRowList() => 'rows',
                in_array($key, static::RELATION_FIELDS, true) => 'relations',
                in_array($key, static::LIST_FIELDS, true) => 'list',
                in_array($key, static::ENTRY_FIELDS, true) => 'entry',
                in_array($key, $choiceKeys, true) => 'choice',
                default => collect($keySets)->search(fn (array $keySet) => in_array($key, $keySet, true))
                    ?: (in_array($key, static::LONG_TEXT_FIELDS, true) || ($field->location === ContributionFieldLocation::Translation && in_array($field->attribute, static::LONG_TRANSLATED_ATTRIBUTES, true)) ? 'longText' : 'text'),
            };
        }

        return $kinds;
    }

    /**
     * What a field searches to pick its entries.
     *
     * @param string $key
     *
     * @return string|null
     */
    protected function fieldSource(string $key): ?string
    {
        if (in_array($key, static::ENTRY_FIELDS, true)) {
            return str(class_basename($this->entry))->plural()->camel()->value();
        }

        if (!in_array($key, static::RELATION_FIELDS, true)) {
            return null;
        }

        return str(class_basename($this->fields()[$key]->relatedModel()))->plural()->camel()->value();
    }

    /**
     * How each column of a row list shows on the form.
     *
     * @param array $inputs
     *
     * @return array
     */
    protected function columnFacts(array $inputs): array
    {
        $sources = ['related' => 'titles', 'character_id' => 'characters', 'person_id' => 'people', 'song_id' => 'songs'];

        return collect($inputs)
            ->map(fn (array $input, string $column) => [
                'key' => $column,
                'name' => $input['label'],
                'kind' => match ($input['kind']) {
                    'search' => 'entry',
                    'select' => 'choice',
                    'checkbox' => 'switch',
                    default => $input['kind'],
                },
                'isRequired' => $input['isRequired'] ?? false,
                'choices' => isset($input['options']) ? $this->choiceList($input['options']) : null,
                'source' => $input['kind'] === 'search' ? ($sources[$column] ?? null) : null,
            ])
            ->values()
            ->all();
    }

    /**
     * The choices of a menu as an ordered list.
     *
     * @param array $options
     *
     * @return array
     */
    protected function choiceList(array $options): array
    {
        return array_map(fn (mixed $value, string $name) => ['value' => $value, 'name' => $name], array_keys($options), array_values($options));
    }

    /**
     * The placeholders of the translated fields in every language shown.
     *
     * @return array
     */
    protected function translationPlaceholders(): array
    {
        $placeholders = [];

        foreach (array_keys($this->values['translations'] ?? []) as $locale) {
            $language = $this->languages[$locale] ?? $locale;
            $placeholders['translations.' . $locale . '.title'] = __('Title in :x', ['x' => $language]);
            $placeholders['translations.' . $locale . '.tagline'] = __('Tagline in :x', ['x' => $language]);
            $placeholders['translations.' . $locale . '.synopsis'] = __('Synopsis in :x', ['x' => $language]);
            $placeholders['translations.' . $locale . '.name'] = __('Name in :x', ['x' => $language]);
            $placeholders['translations.' . $locale . '.short_description'] = __('Short description in :x', ['x' => $language]);
            $placeholders['translations.' . $locale . '.about'] = __('Biography in :x', ['x' => $language]);
            $placeholders['translations.' . $locale . '.description'] = __('Description in :x', ['x' => $language]);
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
        return collect(array_merge(...array_values(static::SECTIONS)))
            ->filter(fn (string $key) => in_array('integer', $this->entry::contributionField($key)->validationRules($this->entry, $key)[$key], true))
            ->values()
            ->all();
    }

    /**
     * The choices of each field picked from a list.
     *
     * @return array
     */
    #[Computed]
    abstract public function options(): array;

    /**
     * The TV ratings as a field picked from a list shows them.
     *
     * @return array
     */
    protected function tvRatingOptions(): array
    {
        return collect(TvRating::getInstances())
            ->mapWithKeys(fn (TvRating $tvRating) => [$tvRating->value => $tvRating->fullName(' · ')])
            ->all();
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

        return collect(Language::namesByCode())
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
        return collect($this->entry::contributionFields())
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

        foreach (static::RELATION_FIELDS as $key) {
            $entries = [...(array) ($this->seenValues[$key] ?? []), ...(array) ($this->values[$key] ?? [])];
            $entryKeys = array_values(array_unique(array_filter($entries, fn (mixed $entry) => is_int($entry))));
            $relatedModel = $this->entry::contributionField($key)->relatedModel();
            $listNames[$key] = match (true) {
                empty($entryKeys) => [],
                is_subclass_of($relatedModel, Enum::class) => array_intersect_key($relatedModel::names(), array_flip($entryKeys)),
                default => $this->relatedNames($relatedModel::withoutGlobalScopes()->whereKey($entryKeys)),
            };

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

        foreach (static::RELATION_FIELDS as $key) {
            $search = trim($this->searches[$key] ?? '');

            if ($search === '') {
                $listMatches[$key] = [];
                continue;
            }

            $relatedModel = $this->entry::contributionField($key)->relatedModel();
            $chosenKeys = array_values(array_filter($this->values[$key], fn (mixed $entry) => is_int($entry)));
            $listMatches[$key] = match (true) {
                is_subclass_of($relatedModel, Enum::class) => $this->enumMatches($relatedModel, $search, $chosenKeys),
                in_array($relatedModel, [Genre::class, Theme::class], true) => $this->relatedNames($relatedModel::query()
                    ->whereNameContains($search)
                    ->whereKeyNot($chosenKeys)
                    ->limit(static::SEARCH_LIMIT)),
                default => $this->relatedNames($relatedModel::query()
                    ->where('name', 'like', '%' . addcslashes($search, '%_\\') . '%')
                    ->whereKeyNot($chosenKeys)
                    ->orderByRaw('name = ? DESC, name LIKE ? DESC', [$search, addcslashes($search, '%_\\') . '%'])
                    ->orderBy('name')
                    ->limit(static::SEARCH_LIMIT)),
            };
        }

        return $listMatches;
    }

    /**
     * The names of the records a query finds keyed by record.
     *
     * @param Builder $query
     *
     * @return array
     */
    private function relatedNames(Builder $query): array
    {
        // A translated name isn't a column of the record.
        return (method_exists($query->getModel(), 'translations') ? $query->get() : $query)
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * The enum members whose names contain the search, best matches first.
     *
     * @param string $enumClass
     * @param string $search
     * @param int[]  $exceptValues
     *
     * @return array
     */
    private function enumMatches(string $enumClass, string $search, array $exceptValues): array
    {
        $needle = mb_strtolower($search);

        return collect($enumClass::names())
            ->except($exceptValues)
            ->filter(fn (string $name) => str_contains(mb_strtolower($name), $needle))
            ->sortBy(fn (string $name) => [mb_strtolower($name) !== $needle, !str_starts_with(mb_strtolower($name), $needle)])
            ->take(static::SEARCH_LIMIT)
            ->all();
    }

    /**
     * The name of the typed tag when no tag has it yet.
     *
     * @return string|null
     */
    #[Computed]
    public function newTagName(): ?string
    {
        $name = $this->entry::contributionField('tags')->normalizeEntry($this->searches['tags']);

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

            foreach (static::LINK_NAMES as $domain => $name) {
                if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                    return $name;
                }
            }

            return __('Website');
        }, $this->values[static::LINKS_FIELD] ?? []);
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
            $field = $this->entry::contributionField($key);
            $seenValue = $this->blankToNull($field->normalize(data_get($this->seenValues, $key)));
            $newValue = $this->blankToNull($field->normalize($this->submittedValue($key, data_get($this->values, $key))));

            if (!$contributionService->isSameValue($seenValue, $newValue)) {
                $changedValues[$key] = [$seenValue, $newValue];
            }
        }

        foreach (static::ROW_FIELDS as $key) {
            $removedRows = array_values($this->rowChanges[$key]['removed'] ?? []);
            $addedRows = array_values($this->rowChanges[$key]['added'] ?? []);

            if (!empty($removedRows) || !empty($addedRows)) {
                $changedValues[$key] = [$removedRows ?: null, $addedRows ?: null];
            }
        }

        return [...$changedValues, ...$this->imageChangedValues(), ...$this->lyricsChangedValues()];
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
        if (in_array($key, static::ROW_FIELDS, true)) {
            return count(($this->rowChanges[$key]['removed'] ?? []) + ($this->rowChanges[$key]['added'] ?? []));
        }

        if (in_array($key, static::IMAGE_FIELDS, true) && !str_ends_with($key, '_order')) {
            return count(array_unique([...array_column((array) $value[0], 'uuid'), ...array_column((array) $value[1], 'uuid')]));
        }

        if (in_array($key, static::LYRICS_FIELDS, true)) {
            return count((array) $value[0]) + count((array) $value[1]);
        }

        if (!in_array($key, static::RELATION_FIELDS, true)) {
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
        foreach (static::SECTIONS as $section => $keys) {
            if (in_array($key, $keys, true)) {
                return $section;
            }
        }

        return 'general';
    }

    /**
     * Fill in the season, and the day when no episodes decide it, from the first aired date.
     *
     * @return void
     */
    private function fillFromFirstAiredDate(): void
    {
        [$seasonKey, $dayKey] = static::DATE_DERIVED_FIELDS;
        $startedAt = (string) $this->values[static::DATE_FIELD];

        if ($startedAt === '') {
            $this->values[$seasonKey] = '';
            return;
        }

        $date = Carbon::hasFormat($startedAt, 'Y-m-d') ? Carbon::createFromFormat('!Y-m-d', $startedAt) : null;

        if ($date?->format('Y-m-d') !== $startedAt) {
            return;
        }

        $this->values[$seasonKey] = season_of_year($date)->value;

        if (!$this->entry instanceof Anime || $this->entry->generateAirDay() === null) {
            $this->values[$dayKey] = $date->dayOfWeek;
        }
    }

    /**
     * The keys of every field in the form.
     *
     * @return string[]
     */
    private function keys(): array
    {
        $keys = array_values(array_diff(array_merge(...array_values(static::SECTIONS)), static::ROW_FIELDS, static::IMAGE_FIELDS, static::LYRICS_FIELDS));

        foreach (array_keys($this->seenValues['translations'] ?? []) as $locale) {
            foreach ($this->translatedAttributes() as $attribute) {
                $keys[] = 'translations.' . $locale . '.' . $attribute;
            }
        }

        return $keys;
    }

    /**
     * The translated attributes people can edit, title first.
     *
     * @param Model|null $entry
     *
     * @return string[]
     */
    public function translatedAttributes(?Model $entry = null): array
    {
        $attributes = collect(($entry ?? $this->entry)::contributionFields())
            ->where('location', '=', ContributionFieldLocation::Translation)
            ->pluck('attribute')
            ->all();

        return array_values(array_intersect(['title', 'name', 'tagline', 'short_description', ...static::LONG_TRANSLATED_ATTRIBUTES], $attributes));
    }

    /**
     * The keys of the fields that hold a color.
     *
     * @return string[]
     */
    #[Computed]
    public function colorKeys(): array
    {
        return collect(array_merge(...array_values(static::SECTIONS)))
            ->filter(fn (string $key) => in_array('hex_color', $this->entry::contributionField($key)?->validationRules($this->entry, $key)[$key] ?? [], true))
            ->values()
            ->all();
    }

    /**
     * The keys of the fields holding a yes or no.
     *
     * @return array
     */
    #[Computed]
    public function booleanKeys(): array
    {
        return collect(array_merge(...array_values(static::SECTIONS)))
            ->filter(fn (string $key) => in_array('boolean', $this->entry::contributionField($key)?->validationRules($this->entry, $key)[$key] ?? [], true))
            ->values()
            ->all();
    }

    /**
     * The keys of the fields that hold a date and time.
     *
     * @return string[]
     */
    #[Computed]
    public function dateTimeKeys(): array
    {
        return collect(array_merge(...array_values(static::SECTIONS)))
            ->filter(fn (string $key) => in_array('date_format:Y-m-d H:i:s', $this->entry::contributionField($key)?->validationRules($this->entry, $key)[$key] ?? [], true))
            ->values()
            ->all();
    }

    /**
     * The keys of the fields that take numbers with decimals.
     *
     * @return string[]
     */
    #[Computed]
    public function decimalKeys(): array
    {
        return collect(array_merge(...array_values(static::SECTIONS)))
            ->filter(fn (string $key) => in_array('numeric', $this->entry::contributionField($key)?->validationRules($this->entry, $key)[$key] ?? [], true))
            ->values()
            ->all();
    }

    /**
     * The keys of the fields that hold a date.
     *
     * @return string[]
     */
    #[Computed]
    public function dateKeys(): array
    {
        return collect(array_merge(...array_values(static::SECTIONS)))
            ->filter(fn (string $key) => in_array('date_format:Y-m-d', $this->entry::contributionField($key)?->validationRules($this->entry, $key)[$key] ?? [], true))
            ->values()
            ->all();
    }

    /**
     * The keys of the fields that hold a time of day.
     *
     * @return string[]
     */
    #[Computed]
    public function timeKeys(): array
    {
        return collect(array_merge(...array_values(static::SECTIONS)))
            ->filter(fn (string $key) => in_array('date_format:H:i:s', $this->entry::contributionField($key)?->validationRules($this->entry, $key)[$key] ?? [], true))
            ->values()
            ->all();
    }

    /**
     * The keys of the single value fields in the General section.
     *
     * @return string[]
     */
    #[Computed]
    public function detailKeys(): array
    {
        return array_values(array_diff(static::SECTIONS['general'] ?? [], ['original_title'], static::ENTRY_FIELDS, static::RELATION_FIELDS, static::LIST_FIELDS, static::NAME_FIELDS, static::LONG_TEXT_FIELDS));
    }

    /**
     * The translated values of the entry in the language.
     *
     * @param string $locale
     *
     * @return array
     */
    private function translationValues(string $locale): array
    {
        $values = [];

        foreach ($this->translatedAttributes() as $attribute) {
            $values[$attribute] = $this->entry->contributionValue('translations.' . $locale . '.' . $attribute);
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
            in_array($key, static::LIST_FIELDS, true), in_array($key, static::RELATION_FIELDS, true) => array_values((array) $value),
            in_array($key, $this->timeKeys, true) && is_string($value) => substr($value, 0, 5),
            in_array($key, $this->booleanKeys, true) => (bool) $value,
            $value === null => '',
            // Air times show in Japan Standard Time.
            in_array($key, $this->dateTimeKeys, true) && is_string($value) => Carbon::parse($value, config('app.timezone'))->setTimezone('Asia/Tokyo')->format('Y-m-d\TH:i:s'),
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
        if (in_array($key, static::LIST_FIELDS, true)) {
            return array_values(array_filter(array_map('trim', (array) $value), fn (string $item) => $item !== ''));
        }

        return match (true) {
            in_array($key, static::RELATION_FIELDS, true) => array_values((array) $value),
            in_array($key, $this->booleanKeys, true) => (bool) $value,
            in_array($key, $this->dateTimeKeys, true) && is_string($value) && $value !== '' => $this->storedDateTime($value),
            default => $value,
        };
    }

    /**
     * A date and time in Japan as the entry stores it.
     *
     * @param string $value
     *
     * @return string
     */
    private function storedDateTime(string $value): string
    {
        foreach (['Y-m-d\TH:i:s', 'Y-m-d\TH:i'] as $format) {
            if (Carbon::hasFormat($value, $format)) {
                return Carbon::createFromFormat($format, $value, 'Asia/Tokyo')->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
            }
        }

        return $value;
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
    abstract public function render(): Application|Factory|View;
}
