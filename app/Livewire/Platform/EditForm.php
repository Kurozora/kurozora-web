<?php

namespace App\Livewire\Platform;

use App\Enums\MediaCollection;
use App\Enums\PlatformType;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Platform;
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
        'general' => ['original_name', 'alternative_names', 'type', 'generation', 'started_at', 'ended_at'],
        'links' => ['slug'],
        'images' => ['media.poster', 'media.banner', 'media.logo'],
    ];

    /**
     * The image collections edited on the form.
     *
     * @var string[]
     */
    const array IMAGE_COLLECTIONS = [MediaCollection::Poster, MediaCollection::Banner, MediaCollection::Logo];

    /**
     * The fields holding images and their order.
     *
     * @var string[]
     */
    const array IMAGE_FIELDS = ['media.poster', 'media.banner', 'media.logo'];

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
     * @param Platform $platform
     *
     * @return void
     */
    public function mount(Platform $platform): void
    {
        $this->mountEntry($platform);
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
        return [
            'type' => PlatformType::asSelectArray(),
        ];
    }

    /**
     * The heading of the translated name and text.
     *
     * @return string
     */
    public function translationsHeading(): string
    {
        return __('Name & About');
    }

    /**
     * The address the slug follows.
     *
     * @return string
     */
    #[Computed]
    public function slugPrefix(): string
    {
        return str(route('platforms.index'))->after('://') . '/';
    }

    /**
     * The address of the platform's page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('platforms.details', $this->entry->refresh());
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
