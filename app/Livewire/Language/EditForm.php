<?php

namespace App\Livewire\Language;

use App\Livewire\Edit\EntryEditForm;
use App\Models\Language;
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
        'general' => ['name', 'code', 'iso_639_3'],
    ];

    /**
     * The fields holding the entry's own names.
     *
     * @var string[]
     */
    const array NAME_FIELDS = ['name'];

    /**
     * Prepare the component.
     *
     * @param Language $language
     *
     * @return void
     */
    public function mount(Language $language): void
    {
        $this->mountEntry($language);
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
        return [];
    }

    /**
     * The address of the language's edit page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('languages.edit', $this->entry->refresh());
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
