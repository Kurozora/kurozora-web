<?php

namespace App\Livewire\Manga;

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

class Chapters extends Component
{
    /**
     * The manga whose chapters are shown.
     *
     * @var Manga $manga
     */
    public Manga $manga;

    /**
     * The volume whose chapters are shown, or null for all of the manga's chapters.
     *
     * @var Volume|null $volume
     */
    public ?Volume $volume = null;

    /**
     * Prepare the component.
     *
     * @param Manga       $manga
     * @param Volume|null $volume
     *
     * @return void
     */
    public function mount(Manga $manga, ?Volume $volume = null): void
    {
        $this->manga = $manga;
        $this->volume = $volume;
    }

    /**
     * Show the reader's new position.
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

        unset($this->reading);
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
     * The chapters grouped by the volume they're in, chapters not yet in a volume last.
     *
     * @return Collection Each group's heading and chapters.
     */
    #[Computed]
    public function groups(): Collection
    {
        $chapters = Chapter::withoutGlobalScopes()
            ->with('translation')
            ->where('manga_id', '=', $this->manga->id)
            ->whereNull('deleted_at')
            ->when($this->volume !== null, fn ($query) => $query->where('volume_id', '=', $this->volume->id))
            ->orderBy('sort_index')
            ->get();

        if ($this->volume !== null) {
            return collect([['heading' => null, 'chapters' => $chapters]]);
        }

        $volumes = Volume::withoutGlobalScopes()
            ->with('translation')
            ->where('manga_id', '=', $this->manga->id)
            ->whereNull('deleted_at')
            ->orderBy('sort_index')
            ->get();
        $volumeIDs = $volumes->pluck('id')->flip();
        $chaptersByVolume = $chapters->groupBy(fn (Chapter $chapter) => $volumeIDs->has($chapter->volume_id) ? $chapter->volume_id : 0);
        $groups = $volumes->filter(fn (Volume $volume) => $chaptersByVolume->has($volume->id))
            ->map(fn (Volume $volume) => ['heading' => $volume->label, 'url' => route('volumes.details', $volume), 'chapters' => $chaptersByVolume->get($volume->id)])
            ->values();

        if ($chaptersByVolume->has(0)) {
            $groups->push(['heading' => __('Not Yet in a Volume'), 'url' => null, 'chapters' => $chaptersByVolume->get(0)]);
        }

        return $groups;
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.manga.chapters');
    }
}
