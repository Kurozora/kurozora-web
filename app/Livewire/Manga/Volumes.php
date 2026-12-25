<?php

namespace App\Livewire\Manga;

use App\Enums\MediaCollection;
use App\Models\Chapter;
use App\Models\Manga;
use App\Models\Volume;
use App\Support\MangaReading;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class Volumes extends Component
{
    // The most volumes the shelf on the manga's page shows.
    const int SHELF_LIMIT = 15;

    /**
     * The manga whose volumes are shown.
     *
     * @var Manga $manga
     */
    public Manga $manga;

    /**
     * Whether the volumes show as a shelf on the manga's page, or as a grid of all of them.
     *
     * @var bool $isShelf
     */
    public bool $isShelf = true;

    /**
     * Prepare the component.
     *
     * @param Manga $manga
     * @param bool  $isShelf
     *
     * @return void
     */
    public function mount(Manga $manga, bool $isShelf = true): void
    {
        $this->manga = $manga;
        $this->isShelf = $isShelf;
    }

    /**
     * Show what the reader has read now.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('manga-reading-updated')]
    public function reload(int $id): void
    {
        if ($id !== $this->manga->id) {
            $this->skipRender();
            return;
        }

        unset($this->reading, $this->nextChapter);
    }

    /**
     * What the viewer has read of the manga.
     *
     * @return MangaReading
     */
    #[Computed]
    public function reading(): MangaReading
    {
        return MangaReading::forViewer($this->manga);
    }

    /**
     * The manga's volumes, each with whether the viewer read it.
     *
     * @return Collection
     */
    #[Computed]
    public function volumes(): Collection
    {
        $volumes = Volume::withoutGlobalScopes()
            ->with(['translation', 'media' => fn ($query) => $query->where('collection_name', '=', MediaCollection::Poster)])
            ->withCount(['chapters' => fn ($query) => $query->withoutGlobalScopes()->whereNull('deleted_at')])
            ->where('manga_id', '=', $this->manga->id)
            ->whereNull('deleted_at')
            ->orderBy('sort_index')
            ->when($this->isShelf, fn ($query) => $query->limit(self::SHELF_LIMIT + 1))
            ->get();
        $readChapterCounts = $this->reading->readChapterIDs->isEmpty() ? collect() : Chapter::withoutGlobalScopes()
            ->whereIn('volume_id', $volumes->pluck('id'))
            ->whereIn('id', $this->reading->readChapterIDs)
            ->whereNull('deleted_at')
            ->groupBy('volume_id')
            ->selectRaw('volume_id, COUNT(*) AS read_count')
            ->pluck('read_count', 'volume_id');

        return $volumes->each(fn (Volume $volume) => $volume->setAttribute('is_read', $this->reading->hasReadVolume($volume))
            ->setAttribute('read_chapters_count', (int) $readChapterCounts->get($volume->id, 0)));
    }

    /**
     * The number of chapters not yet in a volume.
     *
     * @return int
     */
    #[Computed]
    public function unvolumedChapterCount(): int
    {
        return Chapter::withoutGlobalScopes()
            ->where('manga_id', '=', $this->manga->id)
            ->whereNull('deleted_at')
            ->withoutLiveVolume()
            ->count();
    }

    /**
     * The chapter the viewer reads next.
     *
     * @return Chapter|null
     */
    #[Computed]
    public function nextChapter(): ?Chapter
    {
        return auth()->check() && $this->reading->hasReadAnything()
            ? $this->reading->nextChapter()
            : null;
    }

    /**
     * The address of the chapter the viewer reads next.
     *
     * @return string|null
     */
    #[Computed]
    public function nextChapterURL(): ?string
    {
        return $this->nextChapter === null ? null : MangaReading::chapterURL($this->nextChapter);
    }

    /**
     * The poster a volume without a cover shows.
     *
     * @return string|null
     */
    #[Computed]
    public function fallbackPosterURL(): ?string
    {
        return $this->manga->getFirstMediaFullUrl(MediaCollection::Poster()) ?: null;
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.manga.volumes');
    }
}
