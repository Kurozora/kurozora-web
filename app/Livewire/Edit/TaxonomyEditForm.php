<?php

namespace App\Livewire\Edit;

use App\Enums\MediaCollection;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;

abstract class TaxonomyEditForm extends EntryEditForm
{
    /**
     * The column fields in each section of the form.
     *
     * @var array
     */
    const array SECTIONS = [
        'general' => ['name', 'description', 'color', 'background_color_1', 'background_color_2', 'text_color_1', 'text_color_2', 'tv_rating_id', 'is_nsfw'],
        'links' => ['slug'],
        'services' => ['mal_id'],
        'images' => ['media.symbol'],
    ];

    /**
     * The image collections edited on the form.
     *
     * @var string[]
     */
    const array IMAGE_COLLECTIONS = [MediaCollection::Symbol];

    /**
     * The fields holding images and their order.
     *
     * @var string[]
     */
    const array IMAGE_FIELDS = ['media.symbol'];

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
            'tv_rating_id' => $this->tvRatingOptions(),
        ];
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
