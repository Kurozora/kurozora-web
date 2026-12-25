<?php

namespace App\Livewire\Chapter;

use App\Enums\ChapterKind;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Chapter;
use App\Models\Manga;
use App\Models\Volume;
use App\Support\MangaReading;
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
        'general' => ['kind', 'number', 'display_number', 'volume_id', 'sort_index', 'published_at', 'page_count', 'tv_rating_id', 'is_nsfw', 'is_verified'],
    ];

    /**
     * Prepare the component for a chapter, or for a new chapter of the manga.
     *
     * @param Chapter|null $chapter
     * @param Manga|null   $manga
     * @param Volume|null  $volume The volume a new chapter goes in.
     *
     * @return void
     */
    public function mount(?Chapter $chapter = null, ?Manga $manga = null, ?Volume $volume = null): void
    {
        if ($chapter !== null) {
            $this->mountEntry($chapter);
            return;
        }

        $values = [...static::newEntryValues($manga), ...($volume === null ? [] : static::newVolumeEntryValues($volume))];

        $this->mountNewEntry(new Chapter, $manga, array_filter($values, fn (mixed $value) => $value !== null));
    }

    /**
     * The values a new chapter of the volume starts with: right after the volume's last chapter, when there's room.
     *
     * @param Volume $volume
     *
     * @return array
     */
    public static function newVolumeEntryValues(Volume $volume): array
    {
        $chapters = Chapter::withoutGlobalScopes()
            ->where('manga_id', '=', $volume->manga_id)
            ->whereNull('deleted_at');
        $lastChapter = (clone $chapters)->where('volume_id', '=', $volume->id)->orderByDesc('sort_index')->first();

        if ($lastChapter === null) {
            return ['volume_id' => $volume->id];
        }

        $values = ['volume_id' => $volume->id];
        $nextSortIndex = (clone $chapters)->where('sort_index', '>', $lastChapter->sort_index)->min('sort_index');

        if ($nextSortIndex === null) {
            $values['sort_index'] = $lastChapter->sort_index + Chapter::SORT_INDEX_STEP;
        } else if ($nextSortIndex - $lastChapter->sort_index > 1) {
            $values['sort_index'] = intdiv($lastChapter->sort_index + $nextSortIndex, 2);
        }

        // The next number, unless another chapter has it: then the contributor knows better.
        $number = $lastChapter->number === null ? null : floor((float) $lastChapter->number) + 1;
        $values['number'] = $number !== null && !(clone $chapters)->where('number', '=', $number)->exists() ? $number : null;

        return $values;
    }

    /**
     * The values a new chapter of the manga starts with.
     *
     * @param Model $parent
     *
     * @return array
     */
    public static function newEntryValues(Model $parent): array
    {
        $lastChapter = Chapter::withoutGlobalScopes()
            ->where('manga_id', '=', $parent->getKey())
            ->whereNull('deleted_at')
            ->orderByDesc('sort_index')
            ->first();
        $lastNumber = Chapter::withoutGlobalScopes()
            ->where('manga_id', '=', $parent->getKey())
            ->whereNull('deleted_at')
            ->max('number');

        return [
            'kind' => ChapterKind::Regular,
            'number' => floor((float) $lastNumber) + 1,
            'sort_index' => Chapter::nextSortIndex($parent->getKey()),
            'tv_rating_id' => $lastChapter?->tv_rating_id ?? $parent->getAttribute('tv_rating_id'),
            'is_nsfw' => $lastChapter?->is_nsfw ?? $parent->getAttribute('is_nsfw'),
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
        ];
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
            'kind' => ChapterKind::asSelectArray(),
            'volume_id' => Volume::withoutGlobalScopes()
                ->with('translation')
                ->where('manga_id', '=', $this->entry->manga_id)
                ->whereNull('deleted_at')
                ->orderBy('sort_index')
                ->get()
                ->mapWithKeys(fn (Volume $volume) => [$volume->id => $volume->label])
                ->all(),
            'tv_rating_id' => $this->tvRatingOptions(),
        ];
    }

    /**
     * The address of the chapter in its list once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return MangaReading::chapterURL($this->entry);
    }

    /**
     * The address of the manga's chapters.
     *
     * @return string
     */
    protected function parentURL(): string
    {
        return route('manga.chapters', $this->entry->manga()->first());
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
