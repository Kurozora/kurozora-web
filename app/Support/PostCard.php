<?php

namespace App\Support;

use App\Enums\MentionableType;
use App\Enums\ShareCardKind;
use App\Enums\ShareCardStyle;
use App\Enums\UserLibraryKind;
use App\Http\Requests\ShareCardRequest;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Post;
use App\Models\Song;
use App\Models\User;
use App\Traits\Model\Trackable;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class PostCard
{
    // Looks that are calm enough for the feed
    const array STYLES = [ShareCardStyle::Matte, ShareCardStyle::FullArt];

    // Number of titles suggested before a search
    const int MAX_SUGGESTIONS = 10;

    /**
     * Returns the validation rules of a new post's card.
     *
     * @param string $prefix
     *
     * @return array
     */
    public static function rules(string $prefix = ''): array
    {
        return [
            "{$prefix}card" => ['bail', 'sometimes', 'nullable', 'array'],
            "{$prefix}card.type" => ['bail', "required_with:{$prefix}card", 'string', Rule::in(ShareCardKind::clientNames())],
            "{$prefix}card.id" => ['bail', "required_with:{$prefix}card", 'string', 'max:32'],
            "{$prefix}card.style" => ['bail', "required_with:{$prefix}card", 'integer', Rule::in(self::STYLES)],
            "{$prefix}card.shows_status" => ['bail', 'nullable', 'boolean'],
            "{$prefix}card.shows_rating" => ['bail', 'nullable', 'boolean'],
            "{$prefix}card.lines" => ['bail', 'nullable', 'array', 'max:' . ShareCardRequest::MAXIMUM_LINES],
            "{$prefix}card.lines.*" => ['bail', 'string', 'distinct', 'max:16'],
            "{$prefix}card.library" => ['bail', "required_if:{$prefix}card.type," . ShareCardKind::Library()->clientName(), 'nullable', 'array'],
            "{$prefix}card.library.kind" => ['bail', "required_with:{$prefix}card.library", 'integer', new EnumValue(UserLibraryKind::class, false)],
            ...LibraryCard::rules("{$prefix}card.library."),
        ];
    }

    /**
     * Returns the kinds people find when they search for a card.
     *
     * @return int[]
     */
    public static function searchedKinds(): array
    {
        return [
            'Anime' => ShareCardKind::Anime,
            'Manga' => ShareCardKind::Manga,
            'Game' => ShareCardKind::Game,
            'LiveAction' => ShareCardKind::LiveAction,
            'Character' => ShareCardKind::Character,
            'Person' => ShareCardKind::Person,
            'Studio' => ShareCardKind::Studio,
            'Song' => ShareCardKind::Song,
        ];
    }

    /**
     * Returns the names of the kinds people find when they search for a card.
     *
     * @return string[]
     */
    public static function searchedKindTitles(): array
    {
        return [
            'Anime' => __('Anime'),
            'Manga' => __('Manga'),
            'Game' => __('Game'),
            'LiveAction' => __('Live Action'),
            'Character' => __('Character'),
            'Person' => __('Person'),
            'Studio' => __('Studio'),
            'Song' => __('Song'),
        ];
    }

    /**
     * Returns the titles the user changed last in their library.
     *
     * @param User $user
     *
     * @return array
     */
    public static function suggestions(User $user): array
    {
        return $user->library()
            ->with(['trackable' => fn (MorphTo $morphTo) => $morphTo->morphWith(array_fill_keys([Anime::class, Manga::class, Game::class, LiveAction::class], ['media', 'translation']))])
            ->orderByDesc('updated_at')
            ->limit(self::MAX_SUGGESTIONS)
            ->get()
            ->pluck('trackable')
            ->filter()
            ->map(function (Model $title) {
                $type = MentionableType::fromKey(class_basename($title));

                return [
                    'type' => $type->key,
                    'id' => $title->getKey(),
                    'slug' => $title->slug,
                    'title' => $type->displayName($title),
                    'image' => $type->image($title),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Returns the eager load of the pages on the cards of posts.
     *
     * @param User|null $user
     *
     * @return callable
     */
    public static function loader(?User $user): callable
    {
        return function (MorphTo $morphTo) use ($user) {
            $constraints = [];

            foreach (ShareCardKind::getInstances() as $kind) {
                $modelClass = $kind->modelClass();
                $isTitle = in_array(Trackable::class, class_uses_recursive($modelClass), true);

                $constraints[$modelClass] = fn (Builder $query) => $query->with($kind->relations())
                    ->when($isTitle && $user !== null, fn (Builder $query) => $query->with([
                        'library' => fn ($library) => $library->where('user_id', '=', $user->id),
                    ]));
            }

            self::loadLibraryTitles(collect($morphTo->getDictionary()[new User()->getMorphClass()] ?? [])->flatten(1));

            return $morphTo->constrain($constraints);
        };
    }

    /**
     * Loads the titles on the library cards of the given posts.
     *
     * @param Collection $posts
     *
     * @return void
     */
    private static function loadLibraryTitles(Collection $posts): void
    {
        $posts->filter(fn (Post $post) => isset($post->card['library']))
            ->groupBy(fn (Post $post) => $post->card['library']['kind'])
            ->each(function (Collection $posts, int $kind) {
                $titleIDs = $posts->flatMap(fn (Post $post) => $post->card['library']['titles'])
                    ->unique()
                    ->values()
                    ->all();
                $titles = LibraryCard::load($kind, $titleIDs)->keyBy('id');

                foreach ($posts as $post) {
                    $post->cardTitles = new EloquentCollection(
                        array_values(array_filter(array_map(fn (int $titleID) => $titles->get($titleID), $post->card['library']['titles'])))
                    );
                }
            });
    }

    /**
     * Returns the library on the card of a post.
     *
     * @param Post $post
     *
     * @return LibraryCard|null
     */
    private static function libraryOf(Post $post): ?LibraryCard
    {
        $library = $post->card['library'] ?? null;

        if ($library === null) {
            return null;
        }

        if ($post->cardTitles === null) {
            self::loadLibraryTitles(collect([$post]));
        }

        return LibraryCard::kept($post->cardSubject, $library, $post->cardTitles);
    }

    /**
     * Returns the page of the card a client describes.
     *
     * @param array|null $card
     *
     * @return Model|null
     */
    public static function find(?array $card): ?Model
    {
        $kind = ShareCardKind::fromClientName((string) ($card['type'] ?? ''));

        if ($kind === null || empty($card['id'])) {
            return null;
        }

        return $kind->modelClass()::with($kind->relations())
            ->firstWhere($kind->clientIDColumn(), '=', (string) $card['id']);
    }

    /**
     * Returns the columns of the card a post is made with.
     *
     * @param User       $user
     * @param array|null $card
     *
     * @return array
     */
    public static function attributesFor(User $user, ?array $card): array
    {
        $subject = static::find($card);

        if ($subject === null) {
            return [];
        }

        $entry = static::entryOf($user, $subject);
        $isLibrary = $card['type'] === ShareCardKind::Library()->clientName();

        return [
            'card_type' => $subject->getMorphClass(),
            'card_id' => $subject->getKey(),
            'card' => [
                ...($isLibrary ? ['library' => LibraryCard::make($subject, (int) $card['library']['kind'], LibraryCard::choice($card['library']))->toKeep()] : []),
                'style' => (int) $card['style'],
                'status' => ($card['shows_status'] ?? true) ? ($entry['statusValue'] ?? null) : null,
                'rating' => ($card['shows_rating'] ?? true) ? ($entry['rating'] ?? null) : null,
                'lines' => array_values($card['lines'] ?? []),
                'artwork' => $subject instanceof Song ? ShareCardContent::songArtwork($subject) : [],
            ],
        ];
    }

    /**
     * Returns what the user tracked of a page at this moment.
     *
     * @param User  $user
     * @param Model $subject
     *
     * @return array|null
     */
    private static function entryOf(User $user, Model $subject): ?array
    {
        if (!ShareCardContent::isTrackable($subject)) {
            return null;
        }

        $content = new ShareCardContent($subject);
        $content->showEntry($user);

        return $content->entry;
    }

    /**
     * Returns the content of the card on a post.
     *
     * @param Post $post
     *
     * @return ShareCardContent|null
     */
    public static function contentFor(Post $post): ?ShareCardContent
    {
        $subject = $post->card_type === null ? null : $post->cardSubject;

        if ($subject === null) {
            return null;
        }

        $content = new ShareCardContent($subject, $post->card['lines'] ?? [], $post->card['artwork'] ?? [], self::libraryOf($post));
        $rating = $post->card['rating'] ?? null;
        $content->showState($post->card['status'] ?? null, $rating === null ? null : (float) $rating, $post->user);

        return $content;
    }

    /**
     * Returns the card of a post for the API.
     *
     * @param Post $post
     *
     * @return array|null
     */
    public static function forResource(Post $post): ?array
    {
        $content = static::contentFor($post);

        if ($content !== null && (!ClientKinds::canShow($post->cardSubject) || ($content->library !== null && !ClientKinds::includes($content->library->kind)))) {
            return null;
        }

        return $content === null ? null : [
            ...static::identityOf($post->cardSubject, $content->library !== null),
            'style' => $post->card['style'],
            ...$content->forClient(),
        ];
    }

    /**
     * Returns the type and ID clients use for a page.
     *
     * @param Model $subject
     * @param bool  $isLibrary
     *
     * @return array
     */
    public static function identityOf(Model $subject, bool $isLibrary = false): array
    {
        $kind = $isLibrary ? ShareCardKind::Library() : ShareCardKind::fromModel($subject);

        return [
            'type' => $kind->clientName(),
            'id' => (string) $subject->getAttribute($kind->clientIDColumn()),
        ];
    }

    /**
     * Returns the card that is kept in a draft.
     *
     * @param array|null $card
     *
     * @return array|null
     */
    public static function toKeep(?array $card): ?array
    {
        return empty($card) ? null : [
            'type' => $card['type'],
            'id' => (string) $card['id'],
            'style' => (int) $card['style'],
            'shows_status' => (bool) ($card['shows_status'] ?? true),
            'shows_rating' => (bool) ($card['shows_rating'] ?? true),
            'lines' => array_values($card['lines'] ?? []),
            ...(empty($card['library']) ? [] : ['library' => ['kind' => (int) $card['library']['kind'], ...LibraryCard::choice($card['library'])]]),
        ];
    }

    /**
     * Returns the card of a page picked on the website.
     *
     * @param array|null $card
     *
     * @return array|null
     */
    public static function fromWebsite(?array $card): ?array
    {
        [$kindValue, $key] = array_pad(explode('.', (string) ($card['item'] ?? ''), 2), 2, '');

        if (!ctype_digit($kindValue) || !ShareCardKind::hasValue((int) $kindValue) || $key === '') {
            return null;
        }

        $kind = ShareCardKind::fromValue((int) $kindValue);
        $subject = $kind->modelClass()::firstWhere($kind->keyColumn(), '=', $key);
        $isLibrary = $kind->is(ShareCardKind::Library);
        $library = $isLibrary ? LibraryCard::parse((string) ($card['library'] ?? '')) : null;

        return $subject === null || ($isLibrary && $library === null) ? null : [
            ...static::identityOf($subject, $isLibrary),
            ...($isLibrary ? ['library' => ['kind' => $library['kind'], ...($library['choice'] ?? [])]] : []),
            'style' => $card['style'] ?? null,
            'shows_status' => $card['showsStatus'] ?? true,
            'shows_rating' => $card['showsRating'] ?? true,
            'lines' => $card['lines'] ?? [],
        ];
    }

    /**
     * Returns the card of a draft for the website.
     *
     * @param array|null $card
     *
     * @return array|null
     */
    public static function forWebsite(?array $card): ?array
    {
        $kind = ShareCardKind::fromClientName((string) ($card['type'] ?? ''));
        $subject = $kind === null ? null : $kind->modelClass()::firstWhere($kind->clientIDColumn(), '=', $card['id']);

        return $subject === null ? null : [
            'item' => $kind->value . '.' . $subject->getAttribute($kind->keyColumn()),
            'style' => $card['style'],
            'showsStatus' => $card['shows_status'],
            'showsRating' => $card['shows_rating'],
            'lines' => $card['lines'],
            'library' => empty($card['library']) ? null : LibraryCard::make($subject, $card['library']['kind'], $card['library'])->text(),
        ];
    }
}
