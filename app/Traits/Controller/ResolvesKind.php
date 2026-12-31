<?php

namespace App\Traits\Controller;

use App\Enums\TitleType;
use App\Enums\UserLibraryKind;
use App\Models\Manga;
use Illuminate\Support\Collection;

trait ResolvesKind
{
    /**
     * The model class of a library kind.
     *
     * @param int $kind
     *
     * @return string
     */
    protected function modelClass(int $kind): string
    {
        return UserLibraryKind::modelClass($kind);
    }

    /**
     * The media type kind of a library kind.
     *
     * @param int $kind
     *
     * @return string
     */
    protected function mediaTypeKind(int $kind): string
    {
        return match ($kind) {
            UserLibraryKind::Anime => 'anime',
            UserLibraryKind::Manga, UserLibraryKind::Novel => 'manga',
            UserLibraryKind::Game => 'game',
            UserLibraryKind::LiveAction => 'live-action',
        };
    }

    /**
     * The media types of a library kind as search types led by all.
     *
     * @param int $kind
     *
     * @return array
     */
    protected function mediaTypes(int $kind): array
    {
        return collect(TitleType::names($this->mediaTypeKind($kind)))
            ->when($this->modelClass($kind) === Manga::class, fn (Collection $names) => $names->except(Manga::typesOutsideKind($kind)))
            ->sort(SORT_FLAG_CASE | SORT_STRING)
            ->prepend(__('All'), 'all')
            ->toArray();
    }
}
