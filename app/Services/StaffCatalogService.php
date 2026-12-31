<?php

namespace App\Services;

use App\Enums\MediaCollection;
use App\Enums\TvRating;
use App\Enums\UserLibraryKind;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Season;
use App\Models\User;
use App\Support\EntryPresentation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffCatalogService
{
    /**
     * The most titles a TV rating search returns.
     *
     * @var int
     */
    const int TV_RATING_MATCH_LIMIT = 500;

    /**
     * The most titles a TV rating change updates at a time.
     *
     * @var int
     */
    const int TV_RATING_UPDATE_LIMIT = 1000;

    /**
     * The kinds of titles TV ratings can be changed for.
     *
     * @var string[]
     */
    const array TV_RATING_KINDS = ['anime', 'manga', 'novels', 'games', 'live-action'];

    /**
     * The anime whose episode count differs from the episodes on Kurozora.
     *
     * @return Builder
     */
    public function episodeCountMismatches(): Builder
    {
        return Anime::withoutGlobalScopes()
            ->with(['translation', ...EntryPresentation::withImages(MediaCollection::Poster)])
            ->select([Anime::TABLE_NAME . '.id', Anime::TABLE_NAME . '.slug', Anime::TABLE_NAME . '.original_title', Anime::TABLE_NAME . '.episode_count', Anime::TABLE_NAME . '.status_id'])
            ->selectRaw('COUNT(' . Episode::TABLE_NAME . '.id) AS live_episode_count')
            ->join(Season::TABLE_NAME, function ($join) {
                $join->on(Season::TABLE_NAME . '.anime_id', '=', Anime::TABLE_NAME . '.id')
                    ->whereNull(Season::TABLE_NAME . '.deleted_at');
            })
            ->join(Episode::TABLE_NAME, function ($join) {
                $join->on(Episode::TABLE_NAME . '.season_id', '=', Season::TABLE_NAME . '.id')
                    ->whereNull(Episode::TABLE_NAME . '.deleted_at');
            })
            ->whereNull(Anime::TABLE_NAME . '.deleted_at')
            ->where(Anime::TABLE_NAME . '.episode_count', '>', 0)
            ->groupBy(Anime::TABLE_NAME . '.id')
            ->havingRaw('COUNT(' . Episode::TABLE_NAME . '.id) <> ' . Anime::TABLE_NAME . '.episode_count')
            ->orderBy(Anime::TABLE_NAME . '.original_title')
            ->orderBy(Anime::TABLE_NAME . '.id');
    }

    /**
     * The full names of the TV ratings.
     *
     * @return array
     */
    public function tvRatingNames(): array
    {
        return collect(TvRating::getInstances())
            ->mapWithKeys(fn (TvRating $tvRating) => [$tvRating->value => $tvRating->fullName(' · ')])
            ->all();
    }

    /**
     * Whether a TV rating search has anything to narrow by.
     *
     * @param string $search
     * @param string $year
     * @param string $nsfw
     * @param string $currentTvRating
     *
     * @return bool
     */
    public function isTvRatingSearchFiltered(string $search, string $year, string $nsfw, string $currentTvRating): bool
    {
        return mb_strlen(trim($search)) >= 2 || $year !== '' || $nsfw !== '' || $currentTvRating !== '';
    }

    /**
     * The titles of a kind matching a TV rating search.
     *
     * @param string $kind
     * @param string $search
     * @param string $year
     * @param string $nsfw
     * @param string $currentTvRating
     *
     * @return Collection
     */
    public function tvRatingMatches(string $kind, string $search, string $year, string $nsfw, string $currentTvRating): Collection
    {
        if (!$this->isTvRatingSearchFiltered($search, $year, $nsfw, $currentTvRating)) {
            return new Collection;
        }

        $modelClass = $this->modelClassOf($kind);
        $model = new $modelClass;
        $search = trim($search);
        $query = $modelClass::withoutGlobalScopes()
            ->with(['translation', ...EntryPresentation::withImages(MediaCollection::Poster)])
            ->select($model->qualifyColumn('*'))
            ->whereNull($model->qualifyColumn('deleted_at'));

        if ($kind === 'novels') {
            $query->ofLibraryKind(UserLibraryKind::Novel);
        } elseif ($kind === 'manga' && UserLibraryKind::separatesNovels()) {
            $query->ofLibraryKind(UserLibraryKind::Manga);
        }

        if (mb_strlen($search) >= 2) {
            EntryPresentation::whereNameMatches($query, $search, ['original_title'], ['title']);
        } else {
            $query->orderByDesc($model->qualifyColumn('view_count'));
        }

        if (preg_match('/^\d{4}$/', $year) === 1) {
            $query->whereYear($model->qualifyColumn($this->dateColumnOf($kind)), (int) $year);
        }

        if ($nsfw !== '') {
            $query->where($model->qualifyColumn('is_nsfw'), '=', $nsfw === '1');
        }

        if ($currentTvRating !== '') {
            $query->where($model->qualifyColumn('tv_rating_id'), '=', (int) $currentTvRating);
        }

        return $query->limit(self::TV_RATING_MATCH_LIMIT)->get();
    }

    /**
     * Gives the picked titles of a kind a TV rating.
     *
     * @param string $kind
     * @param array  $pickedIDs
     * @param string $tvRating
     * @param string $note
     * @param User   $staffMember
     *
     * @return int The number of titles whose TV rating changed.
     * @throws ValidationException
     * @throws AuthorizationException
     */
    public function applyTvRating(string $kind, array $pickedIDs, string $tvRating, string $note, User $staffMember): int
    {
        $data = Validator::make([
            'pickedIDs' => $pickedIDs,
            'tvRating' => $tvRating,
            'note' => trim($note),
        ], [
            'pickedIDs' => ['bail', 'required', 'array', 'max:' . self::TV_RATING_UPDATE_LIMIT],
            'pickedIDs.*' => ['integer'],
            'tvRating' => ['bail', 'required', Rule::in(array_map('strval', TvRating::getValues()))],
            'note' => ['bail', 'required', 'string', 'max:1000'],
        ], [
            'pickedIDs.required' => __('Pick at least one title.'),
            'pickedIDs.max' => __('Pick at most :x titles at a time.', ['x' => self::TV_RATING_UPDATE_LIMIT]),
            'tvRating.required' => __('Pick the TV rating they get.'),
            'note.required' => __('Add a note saying why.'),
        ])->validate();

        return app(TitleBulkUpdater::class)->update($this->modelClassOf($kind), collect($data['pickedIDs'])->map(fn (mixed $id) => (int) $id), ['tv_rating_id' => (int) $data['tvRating']], $staffMember, $data['note']);
    }

    /**
     * The model of a kind of title.
     *
     * @param string $kind
     *
     * @return string
     */
    public function modelClassOf(string $kind): string
    {
        return match ($kind) {
            'manga', 'novels' => Manga::class,
            'games' => Game::class,
            'live-action' => LiveAction::class,
            default => Anime::class,
        };
    }

    /**
     * The date column a kind of title is filtered by year with.
     *
     * @param string $kind
     *
     * @return string
     */
    public function dateColumnOf(string $kind): string
    {
        return $kind === 'games' ? 'published_at' : 'started_at';
    }
}
