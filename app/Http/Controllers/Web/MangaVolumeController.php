<?php

namespace App\Http\Controllers\Web;

use App\Enums\MediaCollection;
use App\Http\Controllers\Controller;
use App\Models\Manga;
use App\Models\Volume;
use App\Support\MangaReading;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class MangaVolumeController extends Controller
{
    /**
     * Show all volumes of a manga.
     *
     * @param Manga $manga
     *
     * @return Application|Factory|View
     */
    public function index(Manga $manga): Application|Factory|View
    {
        $manga->loadMissing(['media', 'translation']);

        return view('manga.volumes', [
            'manga' => $manga,
        ]);
    }

    /**
     * Show all chapters of a manga.
     *
     * @param Manga $manga
     *
     * @return Application|Factory|View
     */
    public function chapters(Manga $manga): Application|Factory|View
    {
        $manga->loadMissing(['media', 'translation']);

        return view('manga.chapters', [
            'manga' => $manga,
        ]);
    }

    /**
     * Show a volume and its chapters.
     *
     * @param Volume $volume
     *
     * @return Application|Factory|View
     */
    public function show(Volume $volume): Application|Factory|View
    {
        $volume->loadMissing(['translation', 'media']);
        $manga = $volume->manga()
            ->with(['media', 'translation'])
            ->firstOrFail();
        $siblings = Volume::withoutGlobalScopes()
            ->where('manga_edition_id', '=', $volume->manga_edition_id)
            ->whereNull('deleted_at');
        $volume->setAttribute('is_read', MangaReading::forViewer($manga)->hasReadVolume($volume));
        $posterMedia = $volume->getFirstMedia(MediaCollection::Poster);

        return view('volume.details', [
            'manga' => $manga,
            'volume' => $volume,
            'chapterCount' => $volume->chapters()->whereNull('deleted_at')->count(),
            'posterURL' => $posterMedia?->getFullUrl() ?: $manga->getFirstMediaFullUrl(MediaCollection::Poster()),
            'hasPoster' => $posterMedia !== null,
            'previousVolume' => (clone $siblings)->where('number_total', '<', $volume->number_total)->orderByDesc('number_total')->first(),
            'nextVolume' => (clone $siblings)->where('number_total', '>', $volume->number_total)->orderBy('number_total')->first(),
        ]);
    }
}
