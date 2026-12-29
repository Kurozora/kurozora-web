<?php

namespace App\Traits;

use App\Models\Anime;
use App\Models\User;
use App\Traits\Model\Remindable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

trait LoadsTitles
{
    /**
     * The relations a title is shown with.
     *
     * @var array
     */
    const array TITLE_RELATIONS = ['genres', 'media', 'mediaLanguages', 'mediaStat', 'studios', 'themes', 'translation'];

    /**
     * The user who looks at the titles.
     *
     * @var User|null $viewer
     */
    protected ?User $viewer;

    /**
     * The titles of the given rows in the order of the rows.
     *
     * @param Collection $rows
     *
     * @return Collection
     */
    protected function titles(Collection $rows): Collection
    {
        $titles = $rows->groupBy('type')
            ->map(fn (Collection $rows, string $type) => $type::whereKey($rows->pluck('key'))
                ->withoutIgnoreList()
                ->tap(fn ($query) => $this->loadDetails($query, $type))
                ->get()
                ->keyBy('id'));

        return $rows->toBase()
            ->map(fn ($row) => $titles[$row->type][$row->key] ?? null)
            ->filter()
            ->values();
    }

    /**
     * Loads what a title is shown with onto the query.
     *
     * @param Builder|BelongsToMany $query
     * @param string                $type
     *
     * @return void
     */
    protected function loadDetails(Builder|BelongsToMany $query, string $type): void
    {
        $query->with(self::TITLE_RELATIONS)
            ->when($type === Anime::class, function ($query) {
                $query->with(['latestAiredEpisode', 'nextEpisode']);
            });

        if ($this->viewer === null) {
            return;
        }

        $belongsToViewer = function ($query) {
            $query->where('user_id', '=', $this->viewer->id);
        };

        $query->with(['library' => $belongsToViewer, 'mediaRatings' => $belongsToViewer])
            ->withExists(['favoriters as isFavorited' => $belongsToViewer])
            ->when(in_array(Remindable::class, class_uses_recursive($type)), function ($query) use ($belongsToViewer) {
                $query->withExists(['reminderers as isReminded' => $belongsToViewer]);
            });
    }
}
