<?php

namespace App\Traits\Controller;

use App\Enums\UserLibraryKind;
use App\Models\Manga;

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
     * The filterable properties of a library kind.
     *
     * @param int $kind
     *
     * @return array[]
     */
    protected function searchFilters(int $kind): array
    {
        $modelClass = $this->modelClass($kind);

        return $modelClass === Manga::class
            ? Manga::webSearchFilters($kind)
            : $modelClass::webSearchFilters();
    }
}
