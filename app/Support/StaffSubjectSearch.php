<?php

namespace App\Support;

use App\Enums\MediaCollection;
use App\Models\Anime;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Genre;
use App\Models\Manga;
use App\Models\MediaSong;
use App\Models\Minigames\Kotodama\Word;
use App\Models\Person;
use App\Models\Season;
use App\Models\Song;
use App\Models\Studio;
use App\Models\Theme;
use App\Models\Volume;
use Illuminate\Database\Eloquent\Model;

final class StaffSubjectSearch
{
    /**
     * The most matches a search returns.
     *
     * @var int
     */
    const int LIMIT = 10;

    /**
     * The name of a kind of subject.
     *
     * @param string $modelClass
     *
     * @return string
     */
    public static function kindName(string $modelClass): string
    {
        return match ($modelClass) {
            Anime::class => __('Anime'),
            Manga::class => __('Manga'),
            Game::class => __('Game'),
            LiveAction::class => __('Live Action'),
            Character::class => __('Character'),
            Person::class => __('Person'),
            Studio::class => __('Studio'),
            Song::class => __('Song'),
            MediaSong::class => __('Song of a Title'),
            Genre::class => __('Genre'),
            Theme::class => __('Theme'),
            Word::class => __('Word'),
            default => class_basename($modelClass),
        };
    }

    /**
     * The subjects of a kind whose name contains the search.
     *
     * @param string $modelClass
     * @param string $search
     *
     * @return array Each subject's name, detail line and picture by ID.
     */
    public static function matches(string $modelClass, string $search): array
    {
        $search = trim($search);

        if (mb_strlen($search) < 2) {
            return [];
        }

        $subjects = match ($modelClass) {
            Anime::class, Manga::class, Game::class, LiveAction::class => null,
            Person::class => EntryPresentation::whereNameMatches(Person::query(), $search, EntryPresentation::PERSON_NAMES)->with(EntryPresentation::withImages(MediaCollection::Profile))->limit(self::LIMIT)->get(),
            Character::class => EntryPresentation::whereNameMatches(Character::query(), $search, [], ['name'])->with(['translation', ...EntryPresentation::withImages(MediaCollection::Profile)])->limit(self::LIMIT)->get(),
            Studio::class => EntryPresentation::whereNameMatches(Studio::query(), $search, ['name'])->with(EntryPresentation::withImages(MediaCollection::Profile))->limit(self::LIMIT)->get(),
            Song::class => EntryPresentation::whereNameMatches(Song::query(), $search, ['original_title'], ['title'])->with(['translation', ...EntryPresentation::withImages(MediaCollection::Artwork)])->limit(self::LIMIT)->get(),
            MediaSong::class => MediaSong::query()
                ->whereIn('song_id', EntryPresentation::whereNameMatches(Song::query(), $search, ['original_title'], ['title'])->limit(self::LIMIT)->pluck('songs.id'))
                ->with(['song.translation', 'song.media', 'model.translation'])
                ->limit(self::LIMIT)
                ->get(),
            Genre::class, Theme::class => $modelClass::query()->whereNameContains($search)->with(EntryPresentation::withImages(MediaCollection::Symbol))->limit(self::LIMIT)->get(),
            Word::class => Word::query()->where('answer', 'like', mb_strtolower(addcslashes($search, '%_\\')) . '%')->with('subject')->orderBy('answer')->limit(self::LIMIT)->get(),
            default => collect(),
        };

        if ($subjects === null) {
            return EntryPresentation::titleMatches($modelClass, $search, [], self::LIMIT);
        }

        return $subjects->mapWithKeys(fn (Model $subject) => [$subject->getKey() => self::row($subject)])->all();
    }

    /**
     * The rows of many subjects.
     *
     * @param array $subjects Pairs of a subject's kind and ID.
     *
     * @return array The rows keyed by kind and ID joined with a colon.
     */
    public static function rows(array $subjects): array
    {
        return collect($subjects)
            ->groupBy(0)
            ->flatMap(fn ($pairs, string $modelClass) => $modelClass::withoutGlobalScopes()
                ->with(self::eagerLoads($modelClass))
                ->whereKey($pairs->pluck(1)->all())
                ->get()
                ->mapWithKeys(fn (Model $subject) => [$modelClass . ':' . $subject->getKey() => [...self::row($subject), 'url' => self::detailsURL($subject)]]))
            ->all();
    }

    /**
     * The address of a subject's page.
     *
     * @param Model $subject
     *
     * @return string|null
     */
    public static function detailsURL(Model $subject): ?string
    {
        return match (true) {
            $subject instanceof Anime => route('anime.details', $subject),
            $subject instanceof Manga, $subject instanceof LiveAction => $subject->schemaUrl(),
            $subject instanceof Game => route('games.details', $subject),
            $subject instanceof Character => route('characters.details', $subject),
            $subject instanceof Person => route('people.details', $subject),
            $subject instanceof Studio => route('studios.details', $subject),
            $subject instanceof Song => route('songs.details', $subject),
            $subject instanceof Episode => route('episodes.details', $subject),
            $subject instanceof Volume => route('volumes.details', $subject),
            $subject instanceof Chapter => MangaReading::chapterURL($subject),
            $subject instanceof Genre => route('genres.details', $subject),
            $subject instanceof Theme => route('themes.details', $subject),
            default => null,
        };
    }

    /**
     * The relations a subject's row reads.
     *
     * @param string $modelClass
     *
     * @return array
     */
    private static function eagerLoads(string $modelClass): array
    {
        return match ($modelClass) {
            Anime::class, Manga::class, Game::class, LiveAction::class => ['translation', ...EntryPresentation::withImages(MediaCollection::Poster)],
            Person::class, Studio::class => EntryPresentation::withImages(MediaCollection::Profile),
            Character::class => ['translation', ...EntryPresentation::withImages(MediaCollection::Profile)],
            Song::class => ['translation', ...EntryPresentation::withImages(MediaCollection::Artwork)],
            MediaSong::class => ['song.translation', 'song.media', 'model.translation'],
            Word::class => ['subject'],
            Episode::class => ['translation', 'season.anime.translation', ...EntryPresentation::withImages(MediaCollection::Banner)],
            Season::class => ['translation', ...EntryPresentation::withImages(MediaCollection::Poster)],
            Genre::class, Theme::class => EntryPresentation::withImages(MediaCollection::Symbol),
            default => [],
        };
    }

    /**
     * A subject as a row in a list of picks.
     *
     * @param Model $subject
     *
     * @return array The subject's name, detail line and picture.
     */
    public static function row(Model $subject): array
    {
        $nsfwSource = match (true) {
            $subject instanceof MediaSong => $subject->model,
            $subject instanceof Word => $subject->subject,
            default => $subject,
        };

        return ['isNSFW' => EntryPresentation::isAboveViewerTvRating($nsfwSource), ...match (true) {
            $subject instanceof Song => [
                'label' => (string) $subject->title,
                'detail' => (string) ($subject->artist ?: __('Song')),
                'image' => EntryPresentation::firstImage($subject, MediaCollection::Artwork, 'music_album'),
                'shape' => 'square',
            ],
            $subject instanceof MediaSong => [
                'label' => (string) $subject->song?->title,
                'detail' => __(':x · :y', ['x' => (string) $subject->type?->description, 'y' => (string) $subject->model?->title]),
                'image' => EntryPresentation::firstImage($subject->song, MediaCollection::Artwork, 'music_album'),
                'shape' => 'square',
            ],
            $subject instanceof Genre, $subject instanceof Theme => [
                'label' => (string) $subject->name,
                'detail' => self::kindName($subject::class),
                'image' => EntryPresentation::firstImage($subject, MediaCollection::Symbol, 'empty'),
                'shape' => 'square',
            ],
            $subject instanceof Episode => [
                'label' => (string) $subject->title,
                'detail' => __(':x · Episode :y', ['x' => (string) $subject->season?->anime?->title, 'y' => $subject->number_total]),
                'image' => EntryPresentation::firstImage($subject, MediaCollection::Banner, 'episode_banner'),
                'shape' => 'banner',
            ],
            $subject instanceof Word => [
                'label' => mb_strtoupper((string) $subject->answer),
                'detail' => $subject->subject === null ? (string) $subject->difficulty?->description : __(':x · :y', ['x' => (string) $subject->difficulty?->description, 'y' => (string) ($subject->subject->getAttribute('title') ?? $subject->subject->getAttribute('name') ?? $subject->subject->getAttribute('full_name'))]),
                'image' => asset('images/placeholders/empty.webp'),
                'shape' => 'square',
            ],
            default => EntryPresentation::pickerRow($subject),
        }];
    }
}
