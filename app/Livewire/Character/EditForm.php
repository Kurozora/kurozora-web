<?php

namespace App\Livewire\Character;

use App\Enums\CharacterStatus;
use App\Enums\MediaCollection;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Character;
use Carbon\Carbon;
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
        'general' => ['nicknames', 'status', 'debut', 'age', 'birth_month', 'birth_day', 'blood_type', 'height', 'weight', 'bust', 'waist', 'hip', 'favorite_food'],
        'links' => ['slug'],
        'services' => ['mal_id', 'vndb_id'],
        'images' => ['media.profile', 'media.profile_order'],
    ];

    /**
     * The image collections edited on the form.
     *
     * @var string[]
     */
    const array IMAGE_COLLECTIONS = [MediaCollection::Profile];

    /**
     * The fields holding images and their order.
     *
     * @var string[]
     */
    const array IMAGE_FIELDS = ['media.profile', 'media.profile_order'];

    /**
     * The fields edited as a list of items.
     *
     * @var string[]
     */
    const array LIST_FIELDS = ['nicknames'];

    /**
     * The address each ID on another service follows in a link.
     *
     * @var array
     */
    const array SERVICE_LINKS = [
        'mal_id' => 'myanimelist.net/character/',
        'vndb_id' => 'vndb.org/',
    ];

    /**
     * Prepare the component.
     *
     * @param Character $character
     *
     * @return void
     */
    public function mount(Character $character): void
    {
        $this->mountEntry($character);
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
            'status' => CharacterStatus::asSelectArray(),
            'birth_month' => collect(range(1, 12))->mapWithKeys(fn (int $month) => [$month => Carbon::create(2000, $month)->translatedFormat('F')])->all(),
        ];
    }

    /**
     * The address the slug follows.
     *
     * @return string
     */
    #[Computed]
    public function slugPrefix(): string
    {
        return str(route('characters.index'))->after('://') . '/';
    }

    /**
     * The address of the character's page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('characters.details', $this->entry->refresh());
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
