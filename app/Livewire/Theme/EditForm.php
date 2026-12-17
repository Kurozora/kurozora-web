<?php

namespace App\Livewire\Theme;

use App\Livewire\Edit\TaxonomyEditForm;
use App\Models\Theme;
use Livewire\Attributes\Computed;

class EditForm extends TaxonomyEditForm
{
    /**
     * Prepare the component.
     *
     * @param Theme $theme
     *
     * @return void
     */
    public function mount(Theme $theme): void
    {
        $this->mountEntry($theme);
    }

    /**
     * The address the slug follows.
     *
     * @return string
     */
    #[Computed]
    public function slugPrefix(): string
    {
        return str(route('themes.index'))->after('://') . '/';
    }

    /**
     * The address of the theme's page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('themes.details', $this->entry->refresh());
    }
}
