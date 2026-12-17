<?php

namespace App\Livewire\Franchise;

use App\Livewire\Edit\EntryEditForm;
use App\Models\Franchise;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;

class EditForm extends EntryEditForm
{
    /**
     * The column fields in each section of the form.
     *
     * @var array
     */
    const array SECTIONS = [
        'general' => ['name'],
        'links' => ['slug'],
        'services' => ['igdb_id'],
    ];

    /**
     * The fields holding the entry's own names.
     *
     * @var string[]
     */
    const array NAME_FIELDS = ['name'];

    /**
     * The address each ID on another service follows in a link.
     *
     * @var array
     */
    const array SERVICE_LINKS = [];

    /**
     * Prepare the component.
     *
     * @param Franchise $franchise
     *
     * @return void
     */
    public function mount(Franchise $franchise): void
    {
        $this->mountEntry($franchise);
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
            'links' => __('Links'),
            'services' => __('Other Services'),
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
        return [];
    }

    /**
     * The address the slug follows.
     *
     * @return string
     */
    #[Computed]
    public function slugPrefix(): string
    {
        return str(url('franchises'))->after('://') . '/';
    }

    /**
     * The address of the franchise's edit page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('franchises.edit', $this->entry->refresh());
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.edit.profile-form', [
            'entry' => $this->entry,
        ]);
    }
}
