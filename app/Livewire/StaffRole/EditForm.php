<?php

namespace App\Livewire\StaffRole;

use App\Livewire\Edit\EntryEditForm;
use App\Models\StaffRole;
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
        'general' => ['name', 'description'],
    ];

    /**
     * The fields holding the entry's own names.
     *
     * @var string[]
     */
    const array NAME_FIELDS = ['name'];

    /**
     * The fields holding long text.
     *
     * @var string[]
     */
    const array LONG_TEXT_FIELDS = ['description'];

    /**
     * Prepare the component.
     *
     * @param StaffRole $staffRole
     *
     * @return void
     */
    public function mount(StaffRole $staffRole): void
    {
        $this->mountEntry($staffRole);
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
     * The heading of the long text fields.
     *
     * @return string
     */
    public function longTextHeading(): string
    {
        return __('Description');
    }

    /**
     * The address of the role's edit page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('staff-roles.edit', $this->entry->refresh());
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
