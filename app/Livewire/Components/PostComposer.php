<?php

namespace App\Livewire\Components;

use App\Enums\MentionableType;
use App\Enums\PostAudience;
use App\Enums\PostReplyPermission;
use App\Http\Requests\CreateRoomRequest;
use App\Models\Post;
use App\Models\PostBoard;
use App\Models\PostDraft;
use App\Models\PostRecap;
use App\Models\PostPoll;
use App\Models\Room;
use App\Services\AccountSwitcherService;
use App\Services\GifSearchService;
use App\Rules\ValidateGlyphs;
use App\Rules\ValidatePostAttachments;
use App\Support\GifProxyUrl;
use App\Support\GlyphCatalog;
use App\Support\PollRelease;
use App\Support\PostCard;
use App\Support\SpoilerSubjects;
use App\Traits\Livewire\ActsAsAccount;
use App\Traits\Livewire\PresentsAlert;
use BenSampo\Enum\Rules\EnumValue;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\ComponentAttributeBag;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class PostComposer extends Component
{
    use ActsAsAccount,
        PresentsAlert,
        WithFileUploads;

    /**
     * The slug of the account the post is from.
     *
     * @var string|null $author
     */
    public ?string $author = null;

    /**
     * The content of the post.
     *
     * @var string|null $content
     */
    #[Validate]
    public ?string $content;

    /**
     * The character limit for the post.
     *
     * @var int $charLimit
     */
    public int $charLimit;

    #[Validate]
    public $attachments = []; // temporary uploads
    public $meta = []; // [{ spoiler, nsfw, alt }]

    /**
     * The non-user entities mentioned in the post.
     *
     * @var array $mentions
     */
    public array $mentions = []; // [{ type, id }]

    /**
     * The poll of the post.
     *
     * @var array|null $poll
     */
    public ?array $poll = null; // { options, subjects, duration, closes_with }

    /**
     * The page and look of the post's card.
     *
     * @var array|null $card
     */
    public ?array $card = null; // { item, style, showsStatus, showsRating, lines }

    /**
     * The 3x3 or tier list of the post.
     *
     * @var array|null $board
     */
    public ?array $board = null; // { kind, title, items: [{ type, id, tier }] }

    /**
     * The Re:CAP of the post.
     *
     * @var array|null $recap
     */
    public ?array $recap = null; // { year, month, cards }

    /**
     * Whether the post contains spoilers.
     *
     * @var bool $isSpoiler
     */
    public bool $isSpoiler = false;

    /**
     * The title or episode the post spoils.
     *
     * @var array|null $spoiler
     */
    public ?array $spoiler = null; // { type, id }

    /**
     * The posts that follow the first one in its thread.
     *
     * @var array $thread
     */
    public array $thread = []; // [{ content, mentions, poll, card, board, recap }]

    /**
     * Whether the post continues the user's own thread.
     *
     * @var bool $continuesThread
     */
    #[Locked]
    public bool $continuesThread = false;

    /**
     * The ID of the post being replied to.
     *
     * @var int|null $parentID
     */
    #[Locked]
    public ?int $parentID = null;

    /**
     * The ID of the post that's open on the page.
     *
     * @var int|null $openedPostID
     */
    #[Locked]
    public ?int $openedPostID = null;

    /**
     * The slug of the user being replied to.
     *
     * @var string|null $parentUsername
     */
    #[Locked]
    public ?string $parentUsername = null;

    /**
     * Who can see the post.
     *
     * @var int $audience
     */
    public int $audience = PostAudience::Everyone;

    /**
     * Who can reply to the post.
     *
     * @var int $replyPermission
     */
    public int $replyPermission = PostReplyPermission::Everyone;

    /**
     * The ID of the draft the user continues with.
     *
     * @var int|null $draftID
     */
    #[Locked]
    public ?int $draftID = null;

    /**
     * The ID of the post being quoted.
     *
     * @var int|null $quotedPostID
     */
    public ?int $quotedPostID = null;

    /**
     * How the composer is shown on wide and narrow screens.
     *
     * @var string $presentation
     */
    #[Locked]
    public string $presentation = 'inline';

    /**
     * The text a new post starts with.
     *
     * @var string $prefill
     */
    #[Locked]
    public string $prefill = '';

    /**
     * The title or episode a new post is about.
     *
     * @var array|null $subject
     */
    #[Locked]
    public ?array $subject = null; // { type, id, label }

    /**
     * The rules of the component.
     *
     * @return string[][]
     */
    protected function rules(): array
    {
        return [
            'content' => ['bail', 'string', 'min:1', Post::contentLengthRule(), new ValidatePostAttachments(), new ValidateGlyphs()],
            'attachments.*' => 'image|max:2048',
            'audience' => ['bail', 'required', new EnumValue(PostAudience::class)],
            'replyPermission' => ['bail', 'required', new EnumValue(PostReplyPermission::class)],
            'quotedPostID' => ['bail', 'nullable', 'integer', 'exists:' . Post::TABLE_NAME . ',id'],
            ...Post::pollRules(),
            ...PostCard::rules(),
            ...PostBoard::rules(),
            ...PostRecap::rules(),
            ...Post::spoilerRules(),
            ...Post::threadRules(),
        ];
    }

    /**
     * Prepare the component.
     *
     * @param Post|null  $parentPost
     * @param string     $presentation
     * @param string     $prefill
     * @param bool       $continuesThread
     * @param array|null $subject
     * @param int|null   $openedPostID
     *
     * @return void
     */
    public function mount(?Post $parentPost = null, string $presentation = 'inline', string $prefill = '', bool $continuesThread = false, ?array $subject = null, ?int $openedPostID = null): void
    {
        $this->openedPostID = $openedPostID;
        $this->subject = $subject === null ? null : Arr::only($subject, ['type', 'id', 'label']);
        $this->continuesThread = $continuesThread;
        $this->presentation = $parentPost === null ? $presentation : 'reply';
        $this->prefill = $prefill;
        $this->parentID = $parentPost?->id;
        $this->parentUsername = $parentPost?->user->slug;
        $this->charLimit = Post::maxContentLength();
    }

    /**
     * Whether the post is a reply.
     *
     * @return bool
     */
    #[Computed]
    public function isReply(): bool
    {
        return $this->parentID !== null;
    }

    public function addAttachment($file): void
    {
        if (count($this->attachments) < 4) {
            $this->attachments[] = $file;
            $this->meta[] = ['spoiler' => false, 'nsfw' => false, 'alt' => ''];
        }
    }

    public function toggleMeta($idx, $field): void
    {
        $this->meta[$idx][$field] = !$this->meta[$idx][$field];
    }

    public function updatedMeta($idx, $field, $value): void
    {
        $this->meta[$idx][$field] = $value;
    }

    public function removeAttachment($idx): void
    {
        unset($this->attachments[$idx], $this->meta[$idx]);
        $this->attachments = array_values($this->attachments);
        $this->meta = array_values($this->meta);
    }

    /**
     * The stickers available to the signed-in user.
     *
     * @return array
     */
    #[Computed]
    public function stickers(): array
    {
        return GlyphCatalog::stickersFor(auth()->user());
    }

    /**
     * The custom emoji available to the signed-in user.
     *
     * @return array
     */
    #[Computed]
    public function customEmoji(): array
    {
        return GlyphCatalog::emojiFor(auth()->user());
    }

    /**
     * Searches for GIFs matching the given query.
     *
     * @param string           $query
     * @param GifSearchService $gifSearchService
     *
     * @return array
     */
    public function searchGifs(string $query, GifSearchService $gifSearchService, int $page = 1): array
    {
        if (trim($query) === '') {
            return [];
        }

        return $gifSearchService->search($query, 12, $page);
    }

    /**
     * Returns the currently trending GIFs.
     *
     * @param GifSearchService $gifSearchService
     * @param int              $page
     *
     * @return array
     */
    public function trendingGifs(GifSearchService $gifSearchService, int $page = 1): array
    {
        return $gifSearchService->trending(20, $page);
    }

    /**
     * Returns the GIF that stands for trending and for each category.
     *
     * @param GifSearchService $gifSearchService
     *
     * @return array
     */
    public function gifThumbnails(GifSearchService $gifSearchService): array
    {
        return $gifSearchService->thumbnails();
    }

    /**
     * Returns the GIFs favorited by the signed-in user.
     *
     * @return array
     */
    public function favoriteGifs(): array
    {
        return auth()->user()?->favoriteGifItems() ?? [];
    }

    /**
     * Toggles whether the given GIF is favorited by the signed-in user.
     *
     * @param array $gif
     *
     * @return bool Whether the GIF is favorited after the toggle.
     */
    public function toggleFavoriteGif(array $gif): bool
    {
        return auth()->user()?->toggleFavoriteGif($gif['url'], $gif['description'] ?? null) ?? false;
    }

    /**
     * Returns the titles and episodes the user can mark as spoiled.
     *
     * @param string   $query
     * @param int|null $animeID
     *
     * @return array
     */
    #[Renderless]
    public function spoilerSubjects(string $query, ?int $animeID = null): array
    {
        return $this->asAuthor(function () use ($query, $animeID) {
            $user = auth()->user();

            return $user === null ? [] : SpoilerSubjects::suggestions($user, $query, $animeID);
        }, []);
    }

    /**
     * Returns the episodes and anime the user can start a room for.
     *
     * @param string   $query
     * @param int|null $animeID
     *
     * @return array
     */
    #[Renderless]
    public function roomEpisodes(string $query, ?int $animeID = null): array
    {
        return $this->asAuthor(function () use ($query, $animeID) {
            $user = auth()->user();

            return $user === null ? [] : SpoilerSubjects::watchSuggestions($user, $query, $animeID);
        }, []);
    }

    /**
     * Returns what the composer shows of a room.
     *
     * @param string $publicID
     *
     * @return array|null
     */
    #[Renderless]
    public function room(string $publicID): ?array
    {
        $room = Room::with(Room::eagerLoads())
            ->firstWhere('public_id', '=', $publicID);

        return $room === null ? null : $this->roomForClient($room);
    }

    /**
     * Returns the link and card of a room.
     *
     * @param Room $room
     *
     * @return array
     */
    protected function roomForClient(Room $room): array
    {
        return [
            'url' => route('rooms.details', $room),
            'name' => $room->name(),
            'html' => view('components.feed.room-card', ['room' => $room, 'isPreview' => true])->render(),
        ];
    }

    /**
     * Starts a room and returns what the composer shows of it.
     *
     * @param string $episodeID
     * @param int    $access
     * @param int    $remote
     *
     * @return array|null
     */
    #[Renderless]
    public function startRoom(string $episodeID, int $access, int $remote): ?array
    {
        return $this->asAuthor(function () use ($episodeID, $access, $remote) {
            $user = auth()->user();

            if ($user === null) {
                return null;
            }

            if ($user->isTimedOut()) {
                $this->presentAlert(title: __('Watch Together'), message: __('You can’t start rooms while your account is timed out.'));
                return null;
            }

            $attributes = Validator::validate([
                'episode_id' => $episodeID,
                'access' => $access,
                'remote' => $remote,
            ], CreateRoomRequest::roomRules());

            return $this->roomForClient(Room::start($user, $attributes)->load(Room::eagerLoads()));
        }, null);
    }

    /**
     * Returns the releases that can close a poll.
     *
     * @param string $query
     *
     * @return array
     */
    #[Renderless]
    public function pollReleases(string $query): array
    {
        return $this->asAuthor(function () use ($query) {
            $user = auth()->user();

            return $user === null ? [] : PollRelease::suggestions($user, $query);
        }, []);
    }

    /**
     * Returns the titles the user changed last in their library.
     *
     * @return array
     */
    #[Renderless]
    public function cardSubjects(): array
    {
        return $this->asAuthor(function () {
            $user = auth()->user();

            return $user === null ? [] : PostCard::suggestions($user);
        }, []);
    }

    /**
     * Returns the titles in the user's library that can go on a board.
     *
     * @param string $type
     *
     * @return array
     */
    #[Renderless]
    public function boardTitles(string $type): array
    {
        return $this->asAuthor(function () use ($type) {
            $user = auth()->user();
            $type = in_array($type, ['anime', 'manga', 'game', 'liveaction'], true) ? MentionableType::fromWireKey($type) : null;

            return $user === null || $type === null ? [] : PostBoard::suggestions($user, $type);
        }, []);
    }

    /**
     * Returns what the composer shows of a finished board.
     *
     * @param array $board
     *
     * @return array|null
     */
    #[Renderless]
    public function previewBoard(array $board): ?array
    {
        $validator = Validator::make(['board' => $board], PostBoard::rules());

        if ($validator->fails()) {
            $this->presentAlert(title: __('Tier Lists and Grids'), message: $validator->errors()->first());
            return null;
        }

        return $this->boardForClient($validator->validated()['board']);
    }

    /**
     * Returns the board with its card.
     *
     * @param array|null $board
     *
     * @return array|null
     */
    protected function boardForClient(?array $board): ?array
    {
        $postBoard = PostBoard::makeFrom($board);

        return $postBoard === null ? null : [
            ...$postBoard->forResource(),
            'html' => view('components.feed.board', ['board' => $postBoard, 'isPreview' => true])->render(),
        ];
    }

    /**
     * Returns what the composer shows of picked Re:CAP cards.
     *
     * @param array $recap
     *
     * @return array|null
     */
    #[Renderless]
    public function previewRecap(array $recap): ?array
    {
        $validator = Validator::make(['recap' => $recap], PostRecap::rules());

        if ($validator->fails()) {
            $this->presentAlert(title: __('Re:CAP'), message: $validator->errors()->first());
            return null;
        }

        return $this->recapForClient($validator->validated()['recap']);
    }

    /**
     * Returns the Re:CAP with its cards.
     *
     * @param array|null $recap
     *
     * @return array|null
     */
    protected function recapForClient(?array $recap): ?array
    {
        $postRecap = PostRecap::makeFrom($recap);

        if ($postRecap === null) {
            return null;
        }

        $user = auth()->user();
        $deck = $postRecap->deck($user);

        return [
            ...$postRecap->forResource($user),
            'html' => view('components.feed.recap', [
                'recap' => $postRecap,
                'title' => $deck->title(),
                'summary' => $deck->summary(),
                'cards' => $deck->cards($postRecap->cards),
            ])->render(),
        ];
    }

    /**
     * Continues the post as the given account.
     *
     * @param string $slug
     *
     * @return array|null
     */
    #[Renderless]
    public function switchAuthor(string $slug): ?array
    {
        $previousAuthor = $this->author;
        $this->author = $slug;

        $features = $this->asAuthor(fn () => [
            'charLimit' => Post::maxContentLength(),
            'stickers' => GlyphCatalog::stickersFor(auth()->user()),
            'emoji' => GlyphCatalog::emojiFor(auth()->user()),
        ]);

        if ($features === null) {
            $this->author = $previousAuthor;
        } else {
            $this->draftID = null;
        }

        return $features;
    }

    /**
     * Runs the callback as the account the post is from.
     *
     * @param Closure $callback
     * @param mixed   $default
     *
     * @return mixed
     */
    protected function asAuthor(Closure $callback, mixed $default = null): mixed
    {
        return $this->actingAs($this->author, __('Post'), $callback, $default);
    }

    /**
     * Post the post or thread, or the reply to the parent post.
     *
     * @return void
     */
    public function submit(): void
    {
        if (!auth()->check()) {
            $this->redirectRoute('sign-in', navigate: true);
            return;
        }

        $this->asAuthor($this->createPosts(...));
    }

    /**
     * Creates the post or thread for the signed-in user.
     *
     * @return void
     */
    protected function createPosts(): void
    {
        $this->fill($this->withIdentifiedCards($this->only(['card', 'thread'])));

        try {
            $this->validate();
        } catch (ValidationException $exception) {
            $this->presentAlert(title: __('Post'), message: $exception->validator->errors()->first());
            return;
        }

        $user = auth()->user();
        $draft = $this->draft();

        try {
            Post::createThread($user, [
                ...$this->parentAttributes($draft, $this->quotedPostID),
                'content' => $this->content,
                'is_nsfw' => $draft?->is_nsfw ?? false,
                'is_spoiler' => $this->isSpoiler,
                'spoiler' => $this->spoiler,
                'mentions' => $this->mentions,
                'poll' => $this->poll,
                'card' => $this->card,
                'board' => $this->board,
                'recap' => $this->recap,
                'audience' => $this->audience,
                'reply_permission' => $this->replyPermission,
            ], $this->thread);
        } catch (AuthorizationException $exception) {
            $this->presentAlert(title: __('Post'), message: $exception->getMessage());
            return;
        }

        $draft?->delete();
        $this->reset(['poll', 'card', 'board', 'recap', 'isSpoiler', 'spoiler', 'thread', 'draftID', 'quotedPostID', 'audience', 'replyPermission']);

        $this->dispatch('postSubmitted', ['content' => $this->content, 'attachments' => $this->attachments, 'meta' => $this->meta]);
    }

    /**
     * Returns the post and its thread with the cards the way the API describes them.
     *
     * @param array $attributes
     *
     * @return array
     */
    protected function withIdentifiedCards(array $attributes): array
    {
        return [
            ...$attributes,
            'card' => PostCard::fromWebsite($attributes['card'] ?? null),
            'thread' => array_map(fn (array $followUp) => [
                ...$followUp,
                'card' => PostCard::fromWebsite($followUp['card'] ?? null),
            ], $attributes['thread'] ?? []),
        ];
    }

    /**
     * Returns the post being replied to or quoted.
     *
     * @param PostDraft|null $draft
     * @param int|null       $quotedPostID
     *
     * @return array
     */
    protected function parentAttributes(?PostDraft $draft, ?int $quotedPostID): array
    {
        $isReply = $draft->is_reply ?? $this->isReply;

        return [
            'parent_id' => match (true) {
                !$isReply => $quotedPostID,
                $draft === null && $this->continuesThread && auth()->user()?->slug !== $this->parentUsername => $this->openedPostID ?? $this->parentID,
                $draft === null => $this->parentID,
                default => $draft->parent_post_id,
            },
            'is_reply' => $isReply,
            'is_repost' => !$isReply && $quotedPostID !== null,
        ];
    }

    /**
     * Returns the posts the user can pick from to quote.
     *
     * @param string      $list
     * @param string|null $cursor
     *
     * @return array
     */
    #[Renderless]
    public function quotablePosts(string $list, ?string $cursor = null): array
    {
        return $this->asAuthor(function () use ($list, $cursor) {
            $user = auth()->user();
            $query = match (true) {
                $user === null => null,
                $list === 'bookmarks' => $user->bookmarkedPosts()->orderByPivot('id', 'desc'),
                $list === 'likes' => $user->likedPosts()->orderByPivot('id', 'desc'),
                $list === 'posts' => $user->posts()->whereNot(fn ($posts) => $posts->simpleRepostsOnly())->orderByDesc('id'),
                default => null,
            };

            if ($query === null) {
                return ['posts' => [], 'cursor' => null];
            }

            $posts = $query->visibleTo($user)
                ->with(['user.media', 'spoiler' => SpoilerSubjects::loader($user)])
                ->cursorPaginate(25, ['*'], 'cursor', Cursor::fromEncoded($cursor));

            return [
                'posts' => $posts->getCollection()->map($this->quotedPostForClient(...))->all(),
                'cursor' => $posts->nextCursor()?->encode(),
            ];
        }, ['posts' => [], 'cursor' => null]);
    }

    /**
     * Returns what the composer shows of a quoted post.
     *
     * @param Post $post
     *
     * @return array
     */
    protected function quotedPostForClient(Post $post): array
    {
        return [
            'id' => $post->id,
            'isQuotable' => $post->canBeReposted(),
            'html' => view('components.feed.quoted-post', ['post' => $post, 'attributes' => new ComponentAttributeBag()])->render(),
        ];
    }

    /**
     * Returns the signed-in user's drafts or scheduled posts.
     *
     * @param bool $isScheduled
     *
     * @return array
     */
    #[Renderless]
    public function drafts(bool $isScheduled): array
    {
        return $this->asAuthor(function () use ($isScheduled) {
            $user = auth()->user();

            if ($user === null) {
                return [];
            }

            return $user->postDrafts()
                ->with($this->draftParentLoader())
                ->scheduled($isScheduled)
                ->get()
                ->map(fn (PostDraft $draft) => $this->draftForClient($draft))
                ->all();
        }, []);
    }

    /**
     * Continues with a saved draft.
     *
     * @param int $id
     *
     * @return array|null
     */
    #[Renderless]
    public function openDraft(int $id): ?array
    {
        return $this->asAuthor(function () use ($id) {
            $draft = auth()->user()?->postDrafts()
                ->with($this->draftParentLoader())
                ->find($id);
            $this->draftID = $draft?->id;

            return $draft === null ? null : $this->draftForClient($draft);
        });
    }

    /**
     * Starts over with a new post from the signed-in user.
     *
     * @return void
     */
    #[Renderless]
    public function startOver(): void
    {
        $this->reset(['author', 'draftID']);
    }

    /**
     * Saves the post as a draft, or schedules it when it has a date.
     *
     * @param array $attributes
     *
     * @return bool Whether the post was saved.
     */
    #[Renderless]
    public function saveDraft(array $attributes): bool
    {
        if (!auth()->check()) {
            $this->redirectRoute('sign-in', navigate: true);
            return false;
        }

        return $this->asAuthor(fn () => $this->keepDraft($attributes), false);
    }

    /**
     * Keeps the draft for the signed-in user.
     *
     * @param array $attributes
     *
     * @return bool
     */
    protected function keepDraft(array $attributes): bool
    {
        $user = auth()->user();
        $isScheduled = isset($attributes['scheduled_at']);
        $title = $isScheduled ? __('Schedule Post') : __('Drafts');

        if ($user->isTimedOut()) {
            $this->presentAlert(title: $title, message: __('You can’t post while your account is timed out.'));
            return false;
        }

        $draft = $this->draft();
        $validator = Validator::make([
            ...$this->withIdentifiedCards($attributes),
            ...$this->parentAttributes($draft, $attributes['quoted_post_id'] ?? null),
            'is_nsfw' => $draft?->is_nsfw ?? false,
        ], PostDraft::rules($isScheduled));

        if ($validator->fails()) {
            $this->presentAlert(title: $title, message: $validator->errors()->first());
            return false;
        }

        if (PostDraft::keep($user, $validator->validated(), $draft) === null) {
            $this->presentAlert(title: $title, message: __('You can keep up to :x drafts and scheduled posts.', ['x' => PostDraft::MAX_DRAFTS_PER_USER]));
            return false;
        }

        $this->draftID = null;

        return true;
    }

    /**
     * Deletes a draft or scheduled post.
     *
     * @param int $id
     *
     * @return void
     */
    #[Renderless]
    public function deleteDraft(int $id): void
    {
        $this->asAuthor(fn () => auth()->user()?->postDrafts()->whereKey($id)->delete());

        if ($this->draftID === $id) {
            $this->draftID = null;
        }
    }

    /**
     * Returns the draft the user continues with.
     *
     * @return PostDraft|null
     */
    protected function draft(): ?PostDraft
    {
        return $this->draftID === null
            ? null
            : auth()->user()->postDrafts()->find($this->draftID);
    }

    /**
     * Returns the eager load of the post a draft replies to or quotes.
     *
     * @return array
     */
    protected function draftParentLoader(): array
    {
        $user = auth()->user();

        return ['parentPost' => fn ($query) => $query->withinAudienceOf($user)->with(['user', 'spoiler' => SpoilerSubjects::loader($user)])];
    }

    /**
     * Returns what the composer shows of a draft.
     *
     * @param PostDraft $draft
     *
     * @return array
     */
    protected function draftForClient(PostDraft $draft): array
    {
        $user = auth()->user();
        $parentPost = $draft->parentPost;
        $quotedPost = $draft->is_repost ? $parentPost : null;
        $parentContent = $parentPost?->hidesSpoilersFrom($user) ? $parentPost->contentWithoutSpoilersFor($user) : $parentPost?->plainContent();

        return [
            'id' => $draft->id,
            ...$this->draftedPostForClient($draft->only(['content', 'mentions', 'poll', 'card', 'board', 'recap'])),
            'thread' => array_map($this->draftedPostForClient(...), $draft->thread ?? []),
            'isSpoiler' => $draft->is_spoiler,
            'spoiler' => $draft->spoiler === null ? null : [
                'type' => $draft->spoiler['type'],
                'id' => $draft->spoiler['id'],
                'label' => $draft->spoiler['title'],
            ],
            'audience' => $draft->audience->value,
            'replyPermission' => $draft->reply_permission->value,
            'scheduledAt' => $draft->scheduled_at?->timestamp,
            'updatedAt' => $draft->updated_at->timestamp,
            'quote' => $quotedPost === null ? null : $this->quotedPostForClient($quotedPost),
            'parent' => $parentPost === null ? null : [
                'isReply' => $draft->is_reply,
                'label' => $draft->is_reply
                    ? __('Replying to @:x', ['x' => $parentPost->user->slug])
                    : __('Quoting @:x', ['x' => $parentPost->user->slug]),
                'excerpt' => Str::limit($parentContent, 140),
            ],
        ];
    }

    /**
     * Returns what the composer shows of one post of a draft.
     *
     * @param array $post
     *
     * @return array
     */
    protected function draftedPostForClient(array $post): array
    {
        [$text, $roomID] = Room::splitLink($post['content'] ?? '');
        $room = $roomID === null ? null : $this->room($roomID);
        [$content, $imageURLs] = Post::splitImages($room === null ? $post['content'] ?? '' : $text);

        return [
            'content' => $content,
            'room' => $room,
            'gifs' => array_map(fn (string $url) => ['url' => $url, 'previewUrl' => GifProxyUrl::display($url), 'description' => ''], $imageURLs),
            'mentions' => $post['mentions'] ?? [],
            'poll' => $this->draftedPollForClient($post['poll'] ?? null),
            'card' => PostCard::forWebsite($post['card'] ?? null),
            'board' => $this->boardForClient($post['board'] ?? null),
            'recap' => $this->recapForClient($post['recap'] ?? null),
        ];
    }

    /**
     * Returns what the composer shows of the poll of a draft.
     *
     * @param array|null $poll
     *
     * @return array|null
     */
    protected function draftedPollForClient(?array $poll): ?array
    {
        if ($poll === null) {
            return null;
        }

        $release = PollRelease::find($poll['closes_with'] ?? null);
        $options = array_values($poll['options'] ?? []);

        return [
            'options' => $options,
            'subjects' => array_map(function (int $position) use ($poll) {
                $subject = Post::pollSubject($poll['subjects'][$position] ?? null);
                $type = $subject === null ? null : MentionableType::fromModelClass($subject::class);

                return $type === null ? null : [
                    'type' => $type->key,
                    'id' => $subject->getKey(),
                    'title' => $type->displayName($subject),
                    'image' => $type->image($subject),
                ];
            }, array_keys($options)),
            'duration' => (int) ($poll['duration'] ?? PostPoll::DEFAULT_DURATION),
            'closesWith' => $release === null ? null : Arr::only(PollRelease::forClient($release), ['type', 'id', 'closing']),
        ];
    }

    public function render()
    {
        return view('livewire.components.post-composer', [
            'authors' => app(AccountSwitcherService::class)->authors(),
        ]);
    }
}
