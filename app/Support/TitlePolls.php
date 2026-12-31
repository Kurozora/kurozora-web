<?php

namespace App\Support;

use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Mention;
use App\Models\Post;
use App\Models\PostPoll;
use App\Models\User;
use App\View\Components\Feed\PostList;
use Illuminate\Support\Collection;

class TitlePolls
{
    // Number of polls that are shown and that are considered
    const int MAX_POLLS = 10;
    const int MAX_CANDIDATES = 40;

    // Number of hours a closed poll stays
    const int RESULT_HOURS = 24;

    /**
     * Returns the polls about the given title.
     *
     * @param Anime|Manga|Game|LiveAction $title
     *
     * @return Collection
     */
    public static function get(Anime|Manga|Game|LiveAction $title): Collection
    {
        $postIDs = PostPoll::where('ends_at', '>', now()->subHours(self::RESULT_HOURS))
            ->whereIn('post_id', Mention::where('model_type', '=', (new Post())->getMorphClass())
                ->where('recipient_type', '=', $title->getMorphClass())
                ->where('recipient_id', '=', $title->getKey())
                ->select('model_id'))
            ->pluck('post_id');

        // Most titles have no polls.
        if ($postIDs->isEmpty()) {
            return new Collection();
        }

        $visiblePostIDs = PostList::query(false)
            ->whereKey($postIDs)
            ->where('is_spoiler', '=', false)
            ->where('is_nsfw', '=', false)
            ->select('id');

        $polls = PostPoll::with([
            ...PostPoll::resultEagerLoads(auth()->user()),
            'post.user.media',
        ])
            ->withCount('votes')
            ->whereIn('post_id', $visiblePostIDs)
            ->orderByRaw('ends_at <= ?', [now()])
            ->orderByDesc('votes_count')
            ->orderByDesc('id')
            ->limit(self::MAX_CANDIDATES)
            ->get()
            ->filter(fn (PostPoll $poll) => PollContent::question($poll->post) !== '')
            ->toBase();

        return static::alternateKinds($polls);
    }

    /**
     * Returns the posts of the polls about the given title.
     *
     * @param Anime|Manga|Game|LiveAction $title
     * @param User|null        $user
     *
     * @return Collection
     */
    public static function posts(Anime|Manga|Game|LiveAction $title, ?User $user): Collection
    {
        $polls = static::get($title)->keyBy('post_id');

        if ($polls->isEmpty()) {
            return new Collection();
        }

        $posts = Post::whereKey($polls->keys())
            ->forResource($user)
            ->without('poll')
            ->get()
            ->keyBy('id');

        return $polls->filter(fn (PostPoll $poll) => $posts->has($poll->post_id))
            ->map(fn (PostPoll $poll) => $posts[$poll->post_id]->setRelation('poll', $poll))
            ->values();
    }

    /**
     * Returns the polls with neighbors of different kinds where possible.
     *
     * @param Collection $polls
     *
     * @return Collection
     */
    private static function alternateKinds(Collection $polls): Collection
    {
        $kinds = $polls->mapWithKeys(fn (PostPoll $poll) => [$poll->id => PollContent::kind($poll->options)->value]);
        $arranged = new Collection();

        while ($polls->isNotEmpty() && $arranged->count() < self::MAX_POLLS) {
            $previous = $arranged->last();
            $next = $polls->first(fn (PostPoll $poll) => $kinds[$poll->id] !== $kinds->get($previous?->id)
                && $poll->hasEnded() === $polls->first()->hasEnded()) ?? $polls->first();

            $arranged->push($next);
            $polls = $polls->reject(fn (PostPoll $poll) => $poll->is($next));
        }

        return $arranged;
    }
}
