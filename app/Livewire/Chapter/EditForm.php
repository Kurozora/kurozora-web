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
        'general' => ['original_title', 'kind', 'number', 'volume_id', 'number_total', 'published_year', 'published_month', 'published_day', 'page_start', 'page_end'],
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
     * The values a new chapter after the volume's last one starts with.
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
        $lastChapter = (clone $chapters)->where('volume_id', '=', $volume->id)->orderByDesc('number_total')->first();

        if ($lastChapter === null) {
            return ['volume_id' => $volume->id];
        }

        $number = $lastChapter->number === null ? null : $lastChapter->number + 1;

        return [
            'volume_id' => $volume->id,
            'number_total' => $lastChapter->number_total + 1,
            'number' => $number !== null && !(clone $chapters)->where('number', '=', $number)->exists() ? $number : null,
        ];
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
        $lastNumber = Chapter::withoutGlobalScopes()
            ->where('manga_id', '=', $parent->getKey())
            ->whereNull('deleted_at')
            ->max('number');

        return [
            'kind' => ChapterKind::Regular,
            'number' => (int) $lastNumber + 1,
            'number_total' => Chapter::nextNumberTotal($parent->getKey()),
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
        $volumes = Volume::ofLongestEdition($this->entry->manga_id)
            ->orderBy('number_total')
            ->get();

        if ($this->entry->volume_id !== null && !$volumes->contains('id', $this->entry->volume_id)) {
            $volumes = $volumes->concat(Volume::withoutGlobalScopes()
                ->whereKey($this->entry->volume_id)
                ->whereNull('deleted_at')
                ->get());
        }

        return [
            'kind' => ChapterKind::asSelectArray(),
            'volume_id' => $volumes->mapWithKeys(fn (Volume $volume) => [$volume->id => $volume->name])->all(),
            'published_month' => Chapter::publishedMonths(),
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
