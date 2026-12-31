<?php

namespace App\Models;

use App\Enums\MentionableType;
use App\Enums\PostBoardKind;
use App\Support\ClientKinds;
use App\Support\PostCard;
use BenSampo\Enum\Rules\EnumValue;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PostBoard extends KModel
{
    // Table name
    const string TABLE_NAME = 'post_boards';
    protected $table = self::TABLE_NAME;

    /**
     * The most characters the title of a board has.
     */
    const int MAX_TITLE_LENGTH = 50;

    /**
     * The most characters a prompt has.
     */
    const int MAX_PROMPT_LENGTH = 25;

    /**
     * The colors of the tiers keyed by their letter.
     */
    const array TIERS = [
        'S' => '#F2585B',
        'A' => '#F7964A',
        'B' => '#F2C744',
        'C' => '#6CC56A',
        'D' => '#4FA6E8',
        'F' => '#9A7BE0',
    ];

    /**
     * The lowest rating of each tier from S to D.
     */
    const array TIER_RATINGS = [4.5, 4.0, 3.0, 2.0, 1.0];

    /**
     * The most library titles suggested for a board.
     */
    const int MAX_SUGGESTIONS = 60;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'kind' => PostBoardKind::class,
        ];
    }

    /**
     * The post the board belongs to.
     *
     * @return BelongsTo
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * The items on the board in the author's order.
     *
     * @return HasMany
     */
    public function items(): HasMany
    {
        return $this->hasMany(PostBoardItem::class)
            ->orderBy('position');
    }

    /**
     * Returns the eager load of a board with its items.
     *
     * @return Closure
     */
    public static function loader(): Closure
    {
        return fn ($board) => $board->with(['items.subject' => PostPollOption::subjectLoader()]);
    }

    /**
     * Returns the validation rules of a new post's board.
     *
     * @param string $prefix
     * @param bool   $isFinished
     *
     * @return array
     */
    public static function rules(string $prefix = '', bool $isFinished = true): array
    {
        return [
            "{$prefix}board" => array_filter(['bail', 'sometimes', 'nullable', 'array', $isFinished ? static::itemCountRule() : null]),
            "{$prefix}board.kind" => ['bail', "required_with:{$prefix}board", new EnumValue(PostBoardKind::class, false)],
            "{$prefix}board.title" => ['bail', 'nullable', 'string', 'max:' . self::MAX_TITLE_LENGTH],
            "{$prefix}board.items" => ['bail', "required_with:{$prefix}board", 'array', 'max:' . PostBoardKind::TierList()->maximumItems()],
            "{$prefix}board.items.*.type" => ['bail', 'required', 'string', Rule::in(array_map(Str::lower(...), array_keys(PostCard::searchedKinds())))],
            "{$prefix}board.items.*.id" => ['bail', 'required', 'integer'],
            "{$prefix}board.items.*.tier" => ['bail', 'nullable', 'integer', 'between:0,' . (count(self::TIERS) - 1)],
            "{$prefix}board.items.*.prompt" => ['bail', 'nullable', 'string', 'max:' . self::MAX_PROMPT_LENGTH],
        ];
    }

    /**
     * Returns the validation rule that checks how many items a board has.
     *
     * @return Closure
     */
    private static function itemCountRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (!is_array($value) || !is_array($value['items'] ?? null) || !PostBoardKind::hasValue((int) ($value['kind'] ?? -1))) {
                return;
            }

            $kind = PostBoardKind::fromValue((int) $value['kind']);
            $items = collect($value['items'])
                ->filter(fn (mixed $item) => is_array($item));
            $count = $items->unique(fn (array $item) => ($item['type'] ?? '') . '-' . ($item['id'] ?? ''))
                ->count();

            if ($count < $items->count()) {
                $fail(__('A title can only be on the board once.'));
            } else if ($count < $kind->minimumItems() || $count > $kind->maximumItems()) {
                $fail($kind->is(PostBoardKind::TierList)
                    ? __('Pick between :min and :max titles.', ['min' => $kind->minimumItems(), 'max' => $kind->maximumItems()])
                    : __('Pick :x titles.', ['x' => $kind->maximumItems()]));
            } else if ($kind->is(PostBoardKind::Challenge) && $items->contains(fn (array $item) => trim((string) ($item['prompt'] ?? '')) === '')) {
                $fail(__('Each title needs a prompt.'));
            }
        };
    }

    /**
     * Returns the board a client describes without saving it.
     *
     * @param array|null $board
     *
     * @return PostBoard|null
     */
    public static function makeFrom(?array $board): ?PostBoard
    {
        if (empty($board)) {
            return null;
        }

        $kind = PostBoardKind::fromValue((int) $board['kind']);
        $isTierList = $kind->is(PostBoardKind::TierList);
        $isChallenge = $kind->is(PostBoardKind::Challenge);
        $descriptions = collect($board['items'] ?? [])->values();
        $subjects = static::subjectsOf($descriptions->all());
        $items = $descriptions
            ->filter(fn (array $item) => isset($subjects[$item['type'] . '-' . $item['id']]))
            ->values()
            ->map(function (array $item, int $position) use ($subjects, $isTierList, $isChallenge) {
                $subject = $subjects[$item['type'] . '-' . $item['id']];
                $boardItem = new PostBoardItem([
                    'position' => $position,
                    'tier' => $isTierList ? (int) ($item['tier'] ?? 0) : null,
                    'prompt' => $isChallenge ? trim((string) ($item['prompt'] ?? '')) : null,
                    'subject_type' => $subject->getMorphClass(),
                    'subject_id' => $subject->getKey(),
                ]);

                return $boardItem->setRelation('subject', $subject);
            });
        $title = trim((string) ($board['title'] ?? ''));

        return (new PostBoard([
            'kind' => $kind->value,
            'title' => $title === '' ? $kind->defaultTitle() : $title,
        ]))->setRelation('items', new Collection($items->all()));
    }

    /**
     * Returns an unsaved board with as many of the given titles as fit.
     *
     * @param PostBoardKind $kind
     * @param string        $title
     * @param iterable      $subjects
     * @param array         $tiers
     *
     * @return PostBoard
     */
    public static function makeOf(PostBoardKind $kind, string $title, iterable $subjects, array $tiers = []): PostBoard
    {
        $items = collect($subjects)
            ->take($kind->maximumItems())
            ->values()
            ->map(fn (Model $subject, int $position) => (new PostBoardItem([
                'position' => $position,
                'tier' => $tiers[$subject->getKey()] ?? null,
                'subject_type' => $subject->getMorphClass(),
                'subject_id' => $subject->getKey(),
            ]))->setRelation('subject', $subject));

        return (new PostBoard([
            'kind' => $kind->value,
            'title' => Str::limit($title, self::MAX_TITLE_LENGTH, ''),
        ]))->setRelation('items', new Collection($items->all()));
    }

    /**
     * Returns what the described items stand for.
     *
     * @param array $items
     *
     * @return Model[]
     */
    private static function subjectsOf(array $items): array
    {
        $subjects = [];

        foreach (collect($items)->groupBy('type') as $typeName => $group) {
            $type = MentionableType::fromWireKey($typeName);

            if ($type === null || $type->is(MentionableType::User)) {
                continue;
            }

            $relations = $type->is(MentionableType::Person) || $type->is(MentionableType::Studio) ? ['media'] : ['translations', 'media'];

            foreach ($type->model()::with($relations)->findMany($group->pluck('id')) as $subject) {
                $subjects[$typeName . '-' . $subject->getKey()] = $subject;
            }
        }

        return $subjects;
    }

    /**
     * Returns the user's titles of a kind with the best rated ones first.
     *
     * @param User            $user
     * @param MentionableType $type
     *
     * @return array
     */
    public static function suggestions(User $user, MentionableType $type): array
    {
        $morphClass = (new ($type->model()))->getMorphClass();
        $library = $user->library()
            ->select(['trackable_type', 'trackable_id', 'updated_at'])
            ->selectSub(
                $user->mediaRatings()
                    ->select('rating')
                    ->where('model_type', '=', $morphClass)
                    ->whereColumn('model_id', '=', 'trackable_id')
                    ->limit(1),
                'rating'
            )
            ->where('trackable_type', '=', $morphClass)
            ->where('is_hidden', '=', false);

        // The tiers take turns until the list is full.
        $entries = $library->getRelated()
            ->newQueryWithoutScopes()
            ->fromSub($library, 'entries')
            ->with(['trackable' => fn ($trackable) => $trackable->morphWith([$type->model() => ['media', 'translations']])])
            ->orderByRaw('rating IS NULL')
            ->orderByRaw('ROW_NUMBER() OVER (PARTITION BY ' . static::tierExpression() . ' ORDER BY rating DESC, updated_at DESC)')
            ->limit(self::MAX_SUGGESTIONS)
            ->get();

        return $entries->sortBy([['rating', 'desc'], ['updated_at', 'desc']])
            ->filter(fn (Model $entry) => $entry->trackable !== null)
            ->map(fn (Model $entry) => [
                ...PostPollOption::describe($entry->trackable),
                'tier' => $entry->rating === null ? null : static::tierFor((float) $entry->rating),
            ])
            ->values()
            ->all();
    }

    /**
     * Returns the tier a rating belongs to.
     *
     * @param float $rating
     *
     * @return int
     */
    public static function tierFor(float $rating): int
    {
        foreach (self::TIER_RATINGS as $tier => $lowestRating) {
            if ($rating >= $lowestRating) {
                return $tier;
            }
        }

        return count(self::TIER_RATINGS);
    }

    /**
     * Returns the SQL expression of the tier a rating belongs to.
     *
     * @return string
     */
    private static function tierExpression(): string
    {
        $cases = collect(self::TIER_RATINGS)
            ->map(fn (float $lowestRating, int $tier) => "WHEN rating >= {$lowestRating} THEN {$tier}")
            ->implode(' ');

        return "CASE {$cases} ELSE " . count(self::TIER_RATINGS) . ' END';
    }

    /**
     * Saves the board with its items for the given post.
     *
     * @param Post $post
     *
     * @return void
     */
    public function attachTo(Post $post): void
    {
        $post->board()->save($this);
        PostBoardItem::fillAndInsert($this->items
            ->map(fn (PostBoardItem $item) => [...$item->getAttributes(), 'post_board_id' => $this->id])
            ->all());
    }

    /**
     * Returns the items that still have a page.
     *
     * @return Collection
     */
    public function shownItems(): Collection
    {
        return $this->items->filter(fn (PostBoardItem $item) => $item->subject !== null)->values();
    }

    /**
     * Returns the localized count of what is on the board.
     *
     * @return string
     */
    public function countLabel(): string
    {
        $items = $this->shownItems();
        $types = $items->map(fn (PostBoardItem $item) => $item->subjectType()->value)->unique();
        $count = $items->count();

        return match ($types->count() === 1 ? $types->first() : null) {
            MentionableType::Anime => __(':x anime', ['x' => $count]),
            MentionableType::Manga => __(':x manga', ['x' => $count]),
            MentionableType::Game => trans_choice('{1} :x game|[2,*] :x games', $count, ['x' => $count]),
            MentionableType::LiveAction => __(':x live action', ['x' => $count]),
            MentionableType::Character => trans_choice('{1} :x character|[2,*] :x characters', $count, ['x' => $count]),
            MentionableType::Person => trans_choice('{1} :x person|[2,*] :x people', $count, ['x' => $count]),
            MentionableType::Studio => trans_choice('{1} :x studio|[2,*] :x studios', $count, ['x' => $count]),
            MentionableType::Song => trans_choice('{1} :x song|[2,*] :x songs', $count, ['x' => $count]),
            default => __(':x picks', ['x' => $count]),
        };
    }

    /**
     * Returns the board as clients show it.
     *
     * @return array
     */
    public function forResource(): array
    {
        return [
            'kind' => $this->kind->value,
            'title' => $this->title,
            'items' => $this->shownItems()
                ->filter(fn (PostBoardItem $item) => ClientKinds::canShow($item->subject))
                ->values()
                ->map(fn (PostBoardItem $item) => [
                    ...PostPollOption::describe($item->subject),
                    'tier' => $item->tier,
                    'prompt' => $item->prompt,
                ])
                ->all(),
        ];
    }

    /**
     * Returns the board that is kept in a draft.
     *
     * @param array|null $board
     *
     * @return array|null
     */
    public static function toKeep(?array $board): ?array
    {
        return empty($board) ? null : [
            'kind' => (int) $board['kind'],
            'title' => $board['title'] ?? null,
            'items' => array_map(fn (array $item) => [
                'type' => $item['type'],
                'id' => (int) $item['id'],
                'tier' => isset($item['tier']) ? (int) $item['tier'] : null,
                'prompt' => $item['prompt'] ?? null,
            ], array_values($board['items'] ?? [])),
        ];
    }
}
