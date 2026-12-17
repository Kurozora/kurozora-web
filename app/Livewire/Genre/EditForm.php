<?php

namespace App\Livewire\Genre;

use App\Livewire\Edit\TaxonomyEditForm;
use App\Models\Genre;
use Livewire\Attributes\Computed;

class EditForm extends TaxonomyEditForm
{
    /**
     * Prepare the component.
     *
     * @param Genre $genre
     *
     * @return void
     */
    public function mount(Genre $genre): void
    {
        $this->mountEntry($genre);
    }

    /**
     * The address the slug follows.
     *
     * @return string
     */
    #[Computed]
    public function slugPrefix(): string
    {
        return str(route('genres.index'))->after('://') . '/';
    }

    /**
     * The address of the genre's page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('genres.details', $this->entry->refresh());
    }
}
