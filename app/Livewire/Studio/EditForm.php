<?php

namespace App\Livewire\Studio;

use App\Enums\MediaCollection;
use App\Enums\StudioType;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Studio;
use App\Support\EntryPresentation;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Livewire\Attributes\Computed;

class EditForm extends EntryEditForm
{
    /**
     * The column fields in each section of the form.
     *
     * @var array
     */
    const array SECTIONS = [
        'general' => ['name', 'japanese_name', 'alternative_names', 'about', 'type', 'address', 'founded_at', 'defunct_at', 'successor_id'],
        'links' => ['slug', 'website_urls', 'social_urls'],
        'services' => ['mal_id'],
        'images' => ['media.profile', 'media.banner', 'media.logo'],
    ];

    /**
     * The image collections edited on the form.
     *
     * @var string[]
     */
    const array IMAGE_COLLECTIONS = [MediaCollection::Profile, MediaCollection::Banner, MediaCollection::Logo];

    /**
     * The fields holding images and their order.
     *
     * @var string[]
     */
    const array IMAGE_FIELDS = ['media.profile', 'media.banner', 'media.logo'];

    /**
     * The fields edited as a list of items.
     *
     * @var string[]
     */
    const array LIST_FIELDS = ['alternative_names', 'website_urls', 'social_urls'];

    /**
     * The fields holding the entry's own names.
     *
     * @var string[]
     */
    const array NAME_FIELDS = ['name', 'japanese_name'];

    /**
     * The fields holding long text.
     *
     * @var string[]
     */
    const array LONG_TEXT_FIELDS = ['about'];

    /**
     * The fields holding another entry picked by search.
     *
     * @var string[]
     */
    const array ENTRY_FIELDS = ['successor_id'];

    /**
     * Prepare the component.
     *
     * @param Studio $studio
     *
     * @return void
     */
    public function mount(Studio $studio): void
    {
        $this->mountEntry($studio);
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
            'links' => __('Links'),
            'services' => __('Other Services'),
        ] + ($this->entry->exists ? [
            'images' => __('Images'),
        ] : []);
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
            'type' => StudioType::asSelectArray(),
        ];
    }

    /**
     * The heading of the long text fields.
     *
     * @return string
     */
    public function longTextHeading(): string
    {
        return __('About');
    }

    /**
     * The studios matching the search for the successor.
     *
     * @return array Each studio's name, detail line and picture by ID.
     */
    #[Computed]
    public function successorMatches(): array
    {
        return $this->entryFieldMatches('successor_id', $this->searches['successor_id'] ?? '');
    }

    /**
     * The studio that carried on this one's work.
     *
     * @return EloquentCollection
     */
    #[Computed]
    public function pickedSuccessor(): EloquentCollection
    {
        $studioID = (int) ($this->values['successor_id'] ?? 0);

        return $studioID === 0
            ? new EloquentCollection
            : Studio::withoutGlobalScopes()->with(EntryPresentation::withImages(MediaCollection::Profile))->whereKey($studioID)->get();
    }

    /**
     * Make the picked studio the successor.
     *
     * @param int $studioID
     *
     * @return void
     */
    public function pickSuccessor(int $studioID): void
    {
        if (!array_key_exists($studioID, $this->successorMatches)) {
            return;
        }

        $this->values['successor_id'] = $studioID;
        $this->searches['successor_id'] = '';
        unset($this->pickedSuccessor, $this->successorMatches);
        $this->updatedValues($studioID, 'successor_id');
    }

    /**
     * Remove the successor.
     *
     * @return void
     */
    public function clearSuccessor(): void
    {
        $this->values['successor_id'] = '';
        unset($this->pickedSuccessor);
        $this->updatedValues('', 'successor_id');
    }

    /**
     * The address the slug follows.
     *
     * @return string
     */
    #[Computed]
    public function slugPrefix(): string
    {
        return str(route('studios.index'))->after('://') . '/';
    }

    /**
     * The studios matching the search of an entry field.
     *
     * @param string $key
     * @param string $search
     *
     * @return array
     */
    protected function entryFieldMatches(string $key, string $search): array
    {
        $search = trim($search);

        if (mb_strlen($search) < 2) {
            return [];
        }

        return EntryPresentation::whereNameMatches(Studio::withoutGlobalScopes()->whereNull(Studio::TABLE_NAME . '.deleted_at'), $search, ['name', 'japanese_name'])
            ->with(EntryPresentation::withImages(MediaCollection::Profile))
            ->whereKeyNot(array_filter([$this->entry->getKey()]))
            ->limit(static::SEARCH_LIMIT)
            ->get()
            ->mapWithKeys(fn (Studio $studio) => [$studio->id => EntryPresentation::pickerRow($studio)])
            ->all();
    }

    /**
     * The address of the studio's page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('studios.details', $this->entry->refresh());
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.edit.profile-form', [
            'entry' => $this->entry,
        ]);
    }
}
