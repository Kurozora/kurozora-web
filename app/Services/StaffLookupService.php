<?php

namespace App\Services;

use App\Enums\MediaCollection;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Franchise;
use App\Models\Game;
use App\Models\Genre;
use App\Models\Manga;
use App\Models\MediaCast;
use App\Models\Person;
use App\Models\Platform;
use App\Models\Player;
use App\Models\Provider;
use App\Models\Song;
use App\Models\Studio;
use App\Models\Tag;
use App\Models\Theme;
use App\Models\User;
use App\Support\EntryPresentation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;

class StaffLookupService
{
    /**
     * The kinds of lookups and their models.
     *
     * @var array
     */
    const array KINDS = [
        'people' => Person::class,
        'characters' => Character::class,
        'studios' => Studio::class,
        'songs' => Song::class,
        'franchises' => Franchise::class,
        'tags' => Tag::class,
        'genres' => Genre::class,
        'themes' => Theme::class,
        'platforms' => Platform::class,
        'players' => Player::class,
        'providers' => Provider::class,
    ];

    /**
     * Whether the staff member can browse a kind of lookup.
     *
     * @param string    $kind
     * @param User|null $staffMember
     *
     * @return bool
     */
    public function canBrowse(string $kind, ?User $staffMember): bool
    {
        return array_key_exists($kind, self::KINDS)
            && $staffMember?->can('edit-catalog')
            && self::KINDS[$kind]::isContributionEditableBy($staffMember);
    }

    /**
     * The lookups of a kind matching a search.
     *
     * @param string $kind
     * @param string $search
     *
     * @return Builder
     */
    public function lookups(string $kind, string $search): Builder
    {
        $modelClass = self::KINDS[$kind];
        $model = new $modelClass;
        $column = $this->nameColumn($kind);
        $search = trim($search);
        $query = $modelClass::withoutGlobalScopes();

        if (method_exists($model, 'trashed')) {
            $query->whereNull($model->qualifyColumn('deleted_at'));
        }

        if (in_array($kind, ['people', 'characters'], true)) {
            $query = mb_strlen($search) < 2
                ? $query->orderByDesc($model->getQualifiedKeyName())
                : match ($kind) {
                    'people' => EntryPresentation::whereNameMatches($query, $search, EntryPresentation::PERSON_NAMES),
                    default => EntryPresentation::whereNameMatches($query, $search, [], ['name']),
                };

            return $this->withContext($kind, $query);
        }

        if ($search === '') {
            return $this->withContext($kind, $query)->orderByDesc($model->getQualifiedKeyName());
        }

        $prefix = addcslashes($search, '%_\\') . '%';
        $like = '%' . $prefix;
        $qualifiedColumn = $model->qualifyColumn($column);
        $query->where(function ($query) use ($column, $like, $model) {
            $query->where($column, 'like', $like);

            if (method_exists($model, 'translations')) {
                $translatedColumn = $model instanceof Song ? 'title' : 'name';
                $query->orWhereHas('translations', fn ($query) => $query->where($translatedColumn, 'like', $like));
            }
        })->orderByRaw('case when ' . $qualifiedColumn . ' = ? then 0 when ' . $qualifiedColumn . ' like ? then 1 else 2 end', [$search, $prefix]);

        return $this->withContext($kind, $query)
            ->orderBy($model->qualifyColumn($column))
            ->orderBy($model->getQualifiedKeyName());
    }

    /**
     * The name, detail, picture and table cells of a lookup.
     *
     * @param string $kind
     * @param Model  $lookup
     *
     * @return array
     */
    public function row(string $kind, Model $lookup): array
    {
        $titles = fn () => (int) $lookup->getAttribute('animes_count') + (int) $lookup->getAttribute('mangas_count') + (int) $lookup->getAttribute('games_count');
        $count = fn (int $value) => Number::format($value);
        [$image, $shape, $symbol, $cells, $detail] = match ($kind) {
            'people' => [
                EntryPresentation::firstImage($lookup, MediaCollection::Profile, 'person_poster'),
                'circle',
                'person',
                ['cast' => $count((int) $lookup->castings_count), 'staff' => $count((int) $lookup->media_staff_count)],
                trim($lookup->family_name . $lookup->given_name),
            ],
            'characters' => [
                EntryPresentation::firstImage($lookup, MediaCollection::Profile, 'person_poster'),
                'circle',
                'person',
                ['titles' => $count((int) $lookup->titles_count)],
                trans_choice('{0} No titles|{1} 1 title|[2,*] :count titles', (int) $lookup->titles_count),
            ],
            'studios' => [
                EntryPresentation::firstImage($lookup, MediaCollection::Profile, 'studio_profile'),
                'circle',
                'building_2_fill',
                ['type' => (string) $lookup->type?->description, 'titles' => $count($titles()), 'founded' => (string) $lookup->founded_at?->year, 'nsfw' => (bool) $lookup->is_nsfw],
                trim($lookup->type?->description . ' · ' . trans_choice('{0} No titles|{1} 1 title|[2,*] :count titles', $titles()), ' ·'),
            ],
            'songs' => [
                EntryPresentation::firstImage($lookup, MediaCollection::Artwork, 'music_album'),
                'square',
                'music_note',
                ['artist' => (string) $lookup->artist, 'titles' => $count((int) $lookup->media_songs_count), 'lyrics' => (int) $lookup->lyrics_count > 0],
                (string) $lookup->artist,
            ],
            'franchises', 'genres', 'themes' => [
                $lookup->relationLoaded('media') && $lookup->getRelation('media')->isNotEmpty() ? EntryPresentation::firstImage($lookup, MediaCollection::Symbol, 'empty') : null,
                'square',
                $kind === 'franchises' ? 'rectangle_stack_fill' : 'theatermasks',
                ['titles' => $count($titles()), 'nsfw' => (bool) $lookup->getAttribute('is_nsfw')],
                trans_choice('{0} No titles|{1} 1 title|[2,*] :count titles', $titles()),
            ],
            'tags' => [null, 'square', 'list_bullet', ['titles' => $count((int) $lookup->media_tags_count)], (string) $lookup->description],
            'platforms' => [
                $lookup->relationLoaded('media') && $lookup->getRelation('media')->isNotEmpty() ? EntryPresentation::firstImage($lookup, MediaCollection::Logo, 'empty') : null,
                'square',
                'gamecontroller',
                ['type' => (string) $lookup->type?->description, 'generation' => (string) $lookup->generation, 'titles' => $count((int) $lookup->games_count)],
                (string) $lookup->type?->description,
            ],
            default => [
                $lookup->relationLoaded('media') && $lookup->getRelation('media')->isNotEmpty() ? EntryPresentation::firstImage($lookup, MediaCollection::Logo, 'empty') : null,
                'square',
                'play_fill',
                ['website' => (string) parse_url((string) $lookup->getAttribute('url'), PHP_URL_HOST), 'public' => (bool) $lookup->getAttribute('is_public')],
                (string) parse_url((string) $lookup->getAttribute('url'), PHP_URL_HOST),
            ],
        };

        return [
            'key' => $lookup->getKey(),
            'label' => match ($kind) {
                'people' => (string) $lookup->full_name,
                'characters' => (string) $lookup->name,
                default => (string) $lookup->getAttribute($this->nameColumn($kind)),
            },
            'detail' => $detail,
            'isDetailRepeated' => $kind !== 'tags',
            'image' => $image,
            'imageShape' => $shape,
            'isNSFW' => EntryPresentation::isAboveViewerTvRating($lookup),
            'symbol' => $symbol,
            'cells' => $cells,
        ];
    }

    /**
     * The address of a lookup's own picture.
     *
     * @param string $kind
     * @param Model  $lookup
     *
     * @return string|null
     */
    public function pictureURL(string $kind, Model $lookup): ?string
    {
        $collection = match ($kind) {
            'people', 'characters', 'studios' => MediaCollection::Profile,
            'songs' => MediaCollection::Artwork,
            'franchises', 'genres', 'themes' => MediaCollection::Symbol,
            'platforms', 'players', 'providers' => MediaCollection::Logo,
            default => null,
        };

        if ($collection === null || !$lookup->relationLoaded('media')) {
            return null;
        }

        return $lookup->getFirstMediaUrl($collection) ?: null;
    }

    /**
     * The column a kind of lookup is named and sorted by.
     *
     * @param string $kind
     *
     * @return string
     */
    public function nameColumn(string $kind): string
    {
        return match ($kind) {
            'songs' => 'original_title',
            'genres', 'themes', 'platforms', 'players', 'providers' => 'original_name',
            default => 'name',
        };
    }

    /**
     * Loads what the rows of a kind of lookup show.
     *
     * @param string  $kind
     * @param Builder $query
     *
     * @return Builder
     */
    private function withContext(string $kind, Builder $query): Builder
    {
        $unscoped = fn ($query) => $query->withoutGlobalScopes();
        $titleCounts = ['animes as animes_count' => $unscoped, 'mangas as mangas_count' => $unscoped, 'games as games_count' => $unscoped];

        return match ($kind) {
            'people' => $query->with(EntryPresentation::withImages(MediaCollection::Profile))->withCount(['castings', 'mediaStaff']),
            'characters' => $query->with(['translation', ...EntryPresentation::withImages(MediaCollection::Profile)])
                ->withCount(['cast as titles_count' => fn ($query) => $query
                    ->whereIn(MediaCast::TABLE_NAME . '.model_type', [new Anime()->getMorphClass(), new Manga()->getMorphClass(), new Game()->getMorphClass()])
                    ->select(DB::raw('count(distinct ' . MediaCast::TABLE_NAME . '.model_type, ' . MediaCast::TABLE_NAME . '.model_id)'))]),
            'studios' => $query->with(EntryPresentation::withImages(MediaCollection::Profile))->withCount(['anime as animes_count' => $unscoped, 'manga as mangas_count' => $unscoped, 'games as games_count' => $unscoped]),
            'songs' => $query->with(['translation', ...EntryPresentation::withImages(MediaCollection::Artwork)])->withCount(['mediaSongs', 'lyrics']),
            'genres', 'themes' => $query->with(EntryPresentation::withImages(MediaCollection::Symbol))->withCount($titleCounts),
            'franchises' => $query->withCount($titleCounts),
            'tags' => $query->withCount('mediaTags'),
            'platforms' => $query->with(EntryPresentation::withImages(MediaCollection::Logo))->withCount(['games' => $unscoped]),
            default => $query->with(EntryPresentation::withImages(MediaCollection::Logo)),
        };
    }
}
