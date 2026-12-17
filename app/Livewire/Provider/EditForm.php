<?php

namespace App\Livewire\Provider;

use App\Enums\MediaCollection;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Provider;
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
        'general' => ['original_name', 'alternative_names', 'url', 'is_public'],
        'links' => ['slug'],
        'images' => ['media.logo'],
    ];

    /**
     * The image collections edited on the form.
     *
     * @var string[]
     */
    const array IMAGE_COLLECTIONS = [MediaCollection::Logo];

    /**
     * The fields holding images and their order.
     *
     * @var string[]
     */
    const array IMAGE_FIELDS = ['media.logo'];

    /**
     * The fields edited as a list of items.
     *
     * @var string[]
     */
    const array LIST_FIELDS = ['alternative_names'];

    /**
     * The fields holding the entry's own names.
     *
     * @var string[]
     */
    const array NAME_FIELDS = ['original_name'];

    /**
     * Prepare the component.
     *
     * @param Provider $provider
     *
     * @return void
     */
    public function mount(Provider $provider): void
    {
        $this->mountEntry($provider);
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
        ] + ($this->entry->exists ? [
            'images' => __('Images'),
        ] : []);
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
        return str(url('providers'))->after('://') . '/';
    }

    /**
     * The address of the provider's edit page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('providers.edit', $this->entry->refresh());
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
