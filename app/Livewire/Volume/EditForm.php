<?php

namespace App\Livewire\Volume;

use App\Enums\MediaCollection;
use App\Enums\VolumeKind;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Chapter;
use App\Models\Manga;
use App\Models\Volume;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Computed;

class EditForm extends EntryEditForm
{
    /**
     * The column fields in each section of the form.
     *
     * @var array
     */
    const array SECTIONS = [
        'general' => ['kind', 'number', 'display_number', 'sort_index', 'released_at', 'page_count', 'isbn', 'tv_rating_id', 'is_nsfw', 'is_verified'],
        'children' => [],
        'images' => ['media.poster'],
    ];

    /**
     * The image collections edited on the form.
     *
     * @var string[]
     */
    const array IMAGE_COLLECTIONS = [MediaCollection::Poster];

    /**
     * The fields holding images and their order.
     *
     * @var string[]
     */
    const array IMAGE_FIELDS = ['media.poster'];

    /**
     * Prepare the component for a volume, or for a new volume of the manga.
     *
     * @param Volume|null $volume
     * @param Manga|null  $manga
     *
     * @return void
     */
    public function mount(?Volume $volume = null, ?Manga $manga = null): void
    {
        if ($volume !== null) {
            $this->mountEntry($volume);
            return;
        }

        $this->mountNewEntry(new Volume, $manga, static::newEntryValues($manga));
    }

    /**
     * The values a new volume of the manga starts with.
     *
     * @param Model $parent
     *
     * @return array
     */
    public static function newEntryValues(Model $parent): array
    {
        $lastVolume = Volume::withoutGlobalScopes()
            ->where('manga_id', '=', $parent->getKey())
            ->whereNull('deleted_at')
            ->orderByDesc('sort_index')
            ->first();
        $lastNumber = Volume::withoutGlobalScopes()
            ->where('manga_id', '=', $parent->getKey())
            ->where('kind', '=', VolumeKind::Regular)
            ->whereNull('deleted_at')
            ->max('number');

        return [
            'kind' => VolumeKind::Regular,
            'number' => (int) $lastNumber + 1,
            'sort_index' => Volume::nextSortIndex($parent->getKey()),
            'tv_rating_id' => $lastVolume?->tv_rating_id ?? $parent->getAttribute('tv_rating_id'),
            'is_nsfw' => $lastVolume?->is_nsfw ?? $parent->getAttribute('is_nsfw'),
        ];
    }

    /**
     * The volume's chapters, each with a link to its own edit page.
     *
     * @return array
     */
    #[Computed]
    public function children(): array
    {
        $chapters = Chapter::withoutGlobalScopes()
            ->with('translation')
            ->where('volume_id', '=', $this->entry->getKey())
            ->whereNull('deleted_at')
            ->orderBy('sort_index')
            ->limit($this->childLimit + 1)
            ->get();

        return [
            'title' => __('Chapters'),
            'newURL' => route('volumes.chapters.create', $this->entry),
            'newLabel' => __('Add Chapter'),
            'emptyText' => __('This volume has no chapters yet.'),
            'items' => $chapters->take($this->childLimit)->map(fn (Chapter $chapter) => [
                'key' => $chapter->id,
                'label' => $chapter->display_title,
                'detail' => implode(' · ', array_filter([filled($chapter->title) ? $chapter->label : null, $chapter->published_at?->isoFormat('ll')])),
                'image' => null,
                'isWide' => true,
                'editURL' => route('chapters.edit', $chapter),
            ])->all(),
            'hasMore' => $chapters->count() > $this->childLimit,
        ];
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
        ] + ($this->entry->exists ? [
            'children' => __('Chapters'),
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
            'kind' => VolumeKind::asSelectArray(),
            'tv_rating_id' => $this->tvRatingOptions(),
        ];
    }

    /**
     * The address of the volume's page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('volumes.details', $this->entry);
    }

    /**
     * The address of the manga's volumes on its edit page.
     *
     * @return string
     */
    protected function parentURL(): string
    {
        return route('manga.edit', [$this->entry->manga()->first(), 'section' => 'volumes']);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.edit.entry-form');
    }
}
