<?php

namespace App\Support;

use App\Enums\PostBoardKind;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\PostBoard;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class RecapDeck
{
    /**
     * The user whose Re:CAP the cards show.
     *
     * @var User
     */
    private User $user;

    /**
     * The year of the Re:CAP.
     *
     * @var int
     */
    private int $year;

    /**
     * The month of the Re:CAP, or zero for the whole year.
     *
     * @var int
     */
    private int $month;

    /**
     * The cards with a single stat.
     *
     * @var RecapCards
     */
    private RecapCards $statCards;

    /**
     * The period the summaries are made from.
     *
     * @var RecapPeriod
     */
    private RecapPeriod $period;

    /**
     * Create a new instance.
     *
     * @param User             $user
     * @param int              $year
     * @param int              $month
     * @param RecapPeriod|null $period
     */
    public function __construct(User $user, int $year, int $month, ?RecapPeriod $period = null)
    {
        $this->user = $user;
        $this->year = $year;
        $this->month = $month;
        $this->statCards = new RecapCards($user, $year, $month);
        $this->period = $period ?? new RecapPeriod($user, $year, $month);
    }

    /**
     * Returns whose period the cards show.
     *
     * @return string
     */
    public function title(): string
    {
        return __(':x’s :y', ['x' => $this->user->username, 'y' => $this->statCards->periodName()]);
    }

    /**
     * Returns the size of the period in a few words.
     *
     * @return string
     */
    public function summary(): string
    {
        return $this->statCards->summary();
    }

    /**
     * Returns the titles of the cards keyed by card.
     *
     * @return array
     */
    public function titles(): array
    {
        return [...$this->statCards->titles(), ...$this->storyTitles()];
    }

    /**
     * Returns the titles of the summaries keyed by card.
     *
     * @return array
     */
    public function storyTitles(): array
    {
        return array_map(fn (array $card) => match ($card['layout']) {
            'comparison' => $card['subtitle'],
            'summary' => __('Summary'),
            default => $card['title'],
        }, $this->period->shareCards()['cards']);
    }

    /**
     * Returns what the given cards show in the same order.
     *
     * @param array $keys
     *
     * @return array[]
     */
    public function cards(array $keys): array
    {
        $cards = collect($this->statCards->cards($keys))->keyBy('key');

        if ($cards->count() < count($keys)) {
            $shareCards = $this->period->shareCards();
            $titles = $this->storyTitles();

            foreach (array_intersect($keys, array_keys($titles)) as $key) {
                $cards[$key] = $this->statCards->cardWith($key, $titles[$key], [
                    'colors' => $shareCards['brand']['colors'],
                    'brand' => $shareCards['brand'],
                    'story' => $shareCards['cards'][$key],
                ]);
            }
        }

        return collect($keys)
            ->map(fn (string $key) => $cards->get($key))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Returns the tier list and grids made from the titles of the period keyed by card.
     *
     * @return PostBoard[]
     */
    public function boards(): array
    {
        $period = $this->statCards->periodName();
        $models = $this->boardModels();
        $boards = [];

        if ($models->count() >= PostBoardKind::Grid()->maximumItems()) {
            $boards['board-grid'] = PostBoard::makeOf(PostBoardKind::Grid(), __('My 3x3 of :x', ['x' => $period]), $models);
        }

        if ($models->count() >= PostBoardKind::TopTen()->maximumItems()) {
            $boards['board-top-ten'] = PostBoard::makeOf(PostBoardKind::TopTen(), __('My Top 10 of :x', ['x' => $period]), $models);
        }

        $ratings = $this->ratings($models);
        $ratedModels = $models->filter(fn (Model $model) => $ratings->has($model->getKey()))
            ->sortByDesc(fn (Model $model) => $ratings[$model->getKey()])
            ->values();

        if ($ratedModels->count() >= PostBoardKind::TierList()->minimumItems()) {
            $boards['board-tier-list'] = PostBoard::makeOf(PostBoardKind::TierList(), __('My Tier List of :x', ['x' => $period]), $ratedModels, $ratings->map(PostBoard::tierFor(...))->all());
        }

        return $boards;
    }

    /**
     * Returns the titles of the kind tracked the most in the period.
     *
     * @return Collection
     */
    private function boardModels(): Collection
    {
        return $this->period->recaps()
            ->whereIn('type', [Anime::class, Manga::class, Game::class, LiveAction::class])
            ->map(fn ($recap) => $recap->recapItems->pluck('model')->filter()->values())
            ->sortByDesc(fn (Collection $models) => $models->count())
            ->first() ?? collect();
    }

    /**
     * Returns the user's ratings keyed by title.
     *
     * @param Collection $models
     *
     * @return Collection
     */
    private function ratings(Collection $models): Collection
    {
        if ($models->isEmpty()) {
            return collect();
        }

        return $this->user->mediaRatings()
            ->where('model_type', '=', $models->first()->getMorphClass())
            ->whereIn('model_id', $models->map(fn (Model $model) => $model->getKey()))
            ->pluck('rating', 'model_id')
            ->map(fn (mixed $rating) => (float) $rating);
    }
}
