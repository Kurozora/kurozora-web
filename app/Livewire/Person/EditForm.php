<?php

namespace App\Livewire\Person;

use App\Enums\MediaCollection;
use App\Livewire\Anime\EditForm as AnimeEditForm;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Person;
use App\Support\PartialDate;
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
        'general' => ['first_name', 'last_name', 'given_name', 'family_name', 'alternative_names', 'short_description', 'about', 'birth_year', 'birth_month', 'birth_day', 'birth_place', 'deceased_year', 'deceased_month', 'deceased_day'],
        'links' => ['slug', 'website_urls', 'social_urls', 'external_urls'],
        'services' => ['mal_id', 'anidb_id', 'anison_id', 'bgmtv_id', 'discogs_id', 'egs_id', 'imdb_id', 'mbrainz_id', 'mobygames_id', 'vgmdb_id', 'vndb_id', 'wikidata_id'],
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
    const array LIST_FIELDS = ['alternative_names', 'website_urls', 'social_urls', 'external_urls'];

    /**
     * The name fields edited together in the General section.
     *
     * @var string[]
     */
    const array NAME_FIELDS = ['first_name', 'last_name', 'given_name', 'family_name'];

    /**
     * The fields edited as a long text.
     *
     * @var string[]
     */
    const array LONG_TEXT_FIELDS = ['short_description', 'about'];

    /**
     * The address each ID on another service follows in a link.
     *
     * @var array
     */
    const array SERVICE_LINKS = [
        'mal_id' => 'myanimelist.net/people/',
        'anidb_id' => 'anidb.net/creator/',
        'bgmtv_id' => 'bgm.tv/person/',
        'discogs_id' => 'discogs.com/artist/',
        'imdb_id' => 'imdb.com/name/',
        'mbrainz_id' => 'musicbrainz.org/artist/',
        'mobygames_id' => 'mobygames.com/person/',
        'vgmdb_id' => 'vgmdb.net/artist/',
        'vndb_id' => 'vndb.org/',
        'wikidata_id' => 'wikidata.org/wiki/Q',
    ];

    /**
     * The names of websites links often point to.
     *
     * @var array
     */
    const array LINK_NAMES = AnimeEditForm::LINK_NAMES;

    /**
     * Prepare the component.
     *
     * @param Person $person
     *
     * @return void
     */
    public function mount(Person $person): void
    {
        $this->mountEntry($person);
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
        $months = collect(range(1, 12))->mapWithKeys(fn (int $month) => [$month => Carbon::create(PartialDate::LEAP_YEAR, $month)->translatedFormat('F')])->all();

        return [
            'birth_month' => $months,
            'deceased_month' => $months,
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
        return str(route('people.index'))->after('://') . '/';
    }

    /**
     * The address of the person's page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('people.details', $this->entry->refresh());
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
