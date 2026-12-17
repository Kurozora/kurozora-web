<?php

namespace App\Livewire\Song;

use App\Enums\MediaCollection;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Song;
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
        'general' => ['original_title', 'artist', 'original_lyrics', 'copyright'],
        'links' => ['slug'],
        'services' => ['am_id', 'amazon_id', 'deezer_id', 'mal_id', 'spotify_id', 'youtube_id'],
        'images' => ['media.artwork'],
    ];

    /**
     * The image collections edited on the form.
     *
     * @var string[]
     */
    const array IMAGE_COLLECTIONS = [MediaCollection::Artwork];

    /**
     * The fields holding images and their order.
     *
     * @var string[]
     */
    const array IMAGE_FIELDS = ['media.artwork'];

    /**
     * The fields holding the entry's own names.
     *
     * @var string[]
     */
    const array NAME_FIELDS = ['original_title', 'artist'];

    /**
     * The fields holding long text.
     *
     * @var string[]
     */
    const array LONG_TEXT_FIELDS = ['original_lyrics'];

    /**
     * The address each ID on another service follows in a link.
     *
     * @var array
     */
    const array SERVICE_LINKS = [
        'am_id' => 'music.apple.com/song/',
        'deezer_id' => 'deezer.com/track/',
        'spotify_id' => 'open.spotify.com/track/',
        'youtube_id' => 'youtube.com/watch?v=',
    ];

    /**
     * Prepare the component.
     *
     * @param Song $song
     *
     * @return void
     */
    public function mount(Song $song): void
    {
        $this->mountEntry($song);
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
        return [];
    }

    /**
     * The heading of the long text fields.
     *
     * @return string
     */
    public function longTextHeading(): string
    {
        return __('Lyrics');
    }

    /**
     * The heading of the translated name and text.
     *
     * @return string
     */
    public function translationsHeading(): string
    {
        return __('Title & Lyrics');
    }

    /**
     * The address the slug follows.
     *
     * @return string
     */
    #[Computed]
    public function slugPrefix(): string
    {
        return str(route('songs.index'))->after('://') . '/';
    }

    /**
     * The address of the song's page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('songs.details', $this->entry->refresh());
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
