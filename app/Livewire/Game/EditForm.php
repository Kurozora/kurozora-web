<?php

namespace App\Livewire\Game;

use App\Enums\Country;
use App\Enums\DayOfWeek;
use App\Enums\MediaCollection;
use App\Enums\SeasonOfYear;
use App\Enums\Source;
use App\Enums\Status;
use App\Enums\TitleType;
use App\Livewire\Anime\EditForm as AnimeEditForm;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Game;
use App\Support\EntryPresentation;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Livewire\Attributes\Computed;

class EditForm extends EntryEditForm
{
    /**
     * The column fields in each section of the form.
     *
     * @var array
     */
    const array SECTIONS = [
        'general' => ['original_title', 'synonym_titles', 'media_type_id', 'source_id', 'status_id', 'country_id', 'tv_rating_id', 'edition_count', 'duration', 'time_to_beat_hastily', 'time_to_beat_completely', 'is_nsfw', 'copyright', 'parent_id', 'genres', 'themes', 'tags', 'developers', 'publishers', 'studios', 'producers', 'licensors', 'audio_languages', 'subtitle_languages', 'interface_languages', 'text_languages', 'franchises', 'tools'],
        'schedule' => ['published_at', 'publication_day', 'publication_season'],
        'links' => ['slug', 'video_url', 'website_urls'],
        'services' => ['igdb_id', 'igdb_slug', 'vndb_id'],
        'gameplay' => ['platforms', 'game_modes', 'player_perspectives'],
        'related' => ['relations'],
        'people' => ['cast', 'staff'],
        'songs' => ['songs'],
        'videos' => ['videos'],
        'images' => ['media.poster', 'media.banner', 'media.logo', 'media.poster_order', 'media.banner_order', 'media.logo_order'],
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
    const array IMAGE_FIELDS = ['media.poster', 'media.banner', 'media.logo', 'media.poster_order', 'media.banner_order', 'media.logo_order'];

    /**
     * The fields edited one row at a time.
     *
     * @var string[]
     */
    const array ROW_FIELDS = ['platforms', 'game_modes', 'player_perspectives', 'relations', 'cast', 'staff', 'songs', 'videos'];

    /**
     * The fields edited as a list of items.
     *
     * @var string[]
     */
    const array LIST_FIELDS = ['synonym_titles', 'website_urls'];

    /**
     * The fields edited as a list of related records.
     *
     * @var string[]
     */
    const array RELATION_FIELDS = ['genres', 'themes', 'tags', 'developers', 'publishers', 'studios', 'producers', 'licensors', 'audio_languages', 'subtitle_languages', 'interface_languages', 'text_languages', 'franchises', 'tools'];

    /**
     * The relation lists in each card of the General section.
     *
     * @var array
     */
    const array RELATION_CARDS = [
        'genres' => ['genres', 'themes', 'tags'],
        'companies' => ['developers', 'publishers', 'studios', 'producers', 'licensors'],
        'languages' => ['audio_languages', 'subtitle_languages', 'interface_languages', 'text_languages'],
        'franchises' => ['franchises', 'tools'],
    ];

    /**
     * The season and day fields filled in from the release date.
     *
     * @var string[]
     */
    const array DATE_DERIVED_FIELDS = ['publication_season', 'publication_day'];

    /**
     * The field a new release date fills the season and day from.
     *
     * @var string
     */
    const string DATE_FIELD = 'published_at';

    /**
     * The list of links edited in the Links section.
     *
     * @var string
     */
    const string LINKS_FIELD = 'website_urls';

    /**
     * The address each ID on another service follows in a link.
     *
     * @var array
     */
    const array SERVICE_LINKS = [
        'igdb_slug' => 'igdb.com/games/',
        'vndb_id' => 'vndb.org/',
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
     * @param Game $game
     *
     * @return void
     */
    public function mount(Game $game): void
    {
        $this->mountEntry($game);
        $this->searches['parent_id'] = '';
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
            'schedule' => __('Release'),
            'links' => __('Links'),
            'services' => __('Other Services'),
        ] + ($this->entry->exists ? [
            'gameplay' => __('Gameplay'),
            'related' => __('Related Titles'),
            'people' => __('Cast & Staff'),
            'songs' => __('Songs'),
            'videos' => __('Videos'),
            'images' => __('Images'),
        ] : []);
    }

    /**
     * The placeholder of the input that adds to each list.
     *
     * @return array
     */
    protected function listPlaceholders(): array
    {
        return [
            'genres' => __('Another genre'),
            'themes' => __('Another theme'),
            'tags' => __('Another tag'),
            'developers' => __('Another developer'),
            'publishers' => __('Another publisher'),
            'studios' => __('Another studio'),
            'producers' => __('Another producer'),
            'licensors' => __('Another licensor'),
            'audio_languages' => __('Another language'),
            'subtitle_languages' => __('Another language'),
            'interface_languages' => __('Another language'),
            'text_languages' => __('Another language'),
            'franchises' => __('Another franchise'),
            'tools' => __('Another engine'),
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
        return [
            'media_type_id' => collect(TitleType::names('game'))->sort(SORT_FLAG_CASE | SORT_STRING)->all(),
            'source_id' => collect(Source::names())->sort(SORT_FLAG_CASE | SORT_STRING)->all(),
            'status_id' => Status::names('game'),
            'tv_rating_id' => $this->tvRatingOptions(),
            'country_id' => Country::names(),
            'publication_day' => DayOfWeek::asSelectArray(),
            'publication_season' => SeasonOfYear::asSelectArray(),
        ];
    }

    /**
     * The games matching the search for the game this is an edition of.
     *
     * @return array Each game's name, detail line and poster by ID.
     */
    #[Computed]
    public function parentMatches(): array
    {
        return EntryPresentation::titleMatches(Game::class, $this->searches['parent_id'] ?? '', [$this->entry->getKey()], 6);
    }

    /**
     * The game this is an edition of.
     *
     * @return EloquentCollection
     */
    #[Computed]
    public function pickedParent(): EloquentCollection
    {
        $parentID = (int) ($this->values['parent_id'] ?? 0);

        return $parentID === 0
            ? new EloquentCollection
            : Game::withoutGlobalScopes()->with(['translation', ...EntryPresentation::withImages(MediaCollection::Poster)])->whereKey($parentID)->get();
    }

    /**
     * Make the game an edition of the picked game.
     *
     * @param int $gameID
     *
     * @return void
     */
    public function pickParent(int $gameID): void
    {
        if (!array_key_exists($gameID, $this->parentMatches)) {
            return;
        }

        $this->values['parent_id'] = $gameID;
        $this->searches['parent_id'] = '';
        unset($this->pickedParent, $this->parentMatches);
        $this->updatedValues($gameID, 'parent_id');
    }

    /**
     * Make the game stand on its own.
     *
     * @return void
     */
    public function clearParent(): void
    {
        $this->values['parent_id'] = '';
        unset($this->pickedParent);
        $this->updatedValues('', 'parent_id');
    }

    /**
     * The address the slug follows.
     *
     * @return string
     */
    #[Computed]
    public function slugPrefix(): string
    {
        return str(route('games.index'))->after('://') . '/';
    }

    /**
     * The address of the game's page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('games.details', $this->entry->refresh());
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.edit.media-form', [
            'entry' => $this->entry,
        ]);
    }
}
