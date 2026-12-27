<?php

namespace App\Livewire\Components;

use App\Enums\FeedMessageAudience;
use App\Enums\FeedMessageReplyPermission;
use App\Models\FeedMessage;
use App\Models\FeedMessageDraft;
use App\Services\GifSearchService;
use App\Support\GifProxyUrl;
use App\Support\GlyphCatalog;
use App\Traits\Livewire\PresentsAlert;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class FeedMessageComposer extends Component
{
    use PresentsAlert,
        WithFileUploads;

    /**
     * The content of the message.
     *
     * @var string|null $content
     */
    #[Validate]
    public ?string $content;

    /**
     * The character limit for the message.
     *
     * @var int $charLimit
     */
    public int $charLimit;

    #[Validate]
    public $attachments = []; // temporary uploads
    public $meta = []; // [{ spoiler, nsfw, alt }]

    /**
     * The non-user entities mentioned in the message.
     *
     * @var array $mentions
     */
    public array $mentions = []; // [{ type, id }]

    /**
     * The options and duration of the message's poll.
     *
     * @var array|null $poll
     */
    public ?array $poll = null;

    /**
     * The ID of the message being replied to.
     *
     * @var int|null $parentID
     */
    #[Locked]
    public ?int $parentID = null;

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
    public int $audience = FeedMessageAudience::Everyone;

    /**
     * Who can reply to the post.
     *
     * @var int $replyPermission
     */
    public int $replyPermission = FeedMessageReplyPermission::Everyone;

    /**
     * The ID of the draft the user continues with.
     *
     * @var int|null $draftID
     */
    #[Locked]
    public ?int $draftID = null;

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
     * The rules of the component.
     *
     * @return string[][]
     */
    protected function rules(): array
    {
        return [
            'content' => ['bail', 'string', 'min:1', FeedMessage::contentLengthRule()],
            'attachments.*' => 'image|max:2048',
            'audience' => ['bail', 'required', new EnumValue(FeedMessageAudience::class)],
            'replyPermission' => ['bail', 'required', new EnumValue(FeedMessageReplyPermission::class)],
            ...FeedMessage::pollRules(),
        ];
    }

    /**
     * Prepare the component.
     *
     * @param FeedMessage|null $parentMessage
     * @param string           $presentation
     * @param string           $prefill
     *
     * @return void
     */
    public function mount(?FeedMessage $parentMessage = null, string $presentation = 'inline', string $prefill = ''): void
    {
        $this->presentation = $parentMessage === null ? $presentation : 'reply';
        $this->prefill = $prefill;
        $this->parentID = $parentMessage?->id;
        $this->parentUsername = $parentMessage?->user->slug;
        $this->charLimit = FeedMessage::maxContentLength();
    }

    /**
     * Whether the message is a reply.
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
     * Returns a representative thumbnail GIF for trending and for each given category.
     *
     * @param array            $categories
     * @param GifSearchService $gifSearchService
     *
     * @return array
     */
    public function gifTileThumbnails(array $categories, GifSearchService $gifSearchService): array
    {
        $thumbnails = [
            'trending' => Cache::remember('gif-tile-thumb:trending', now()->addMinutes(30), function () use ($gifSearchService) {
                return $gifSearchService->trending(1)[0] ?? null;
            }),
        ];

        foreach ($categories as $category) {
            $thumbnails[$category] = Cache::remember("gif-tile-thumb:{$category}", now()->addMinutes(30), function () use ($category, $gifSearchService) {
                return $gifSearchService->search($category, 1)[0] ?? null;
            });
        }

        return $thumbnails;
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
     * Post the message, or the reply to the parent message.
     *
     * @return void
     */
    public function submit(): void
    {
        if (!auth()->check()) {
            $this->redirectRoute('sign-in', navigate: true);
            return;
        }

        $this->validate();

        $user = auth()->user();
        $draft = $this->draft();

        try {
            FeedMessage::createFor($user, [
                'parent_id' => $draft->parent_feed_message_id ?? $this->parentID,
                'content' => $this->content,
                'is_reply' => $draft?->is_reply || $this->isReply,
                'is_reshare' => $draft?->is_reshare ?? false,
                'is_nsfw' => $draft?->is_nsfw ?? false,
                'is_spoiler' => $draft?->is_spoiler ?? false,
                'mentions' => $this->mentions,
                'poll' => $this->poll,
                'audience' => $this->audience,
                'reply_permission' => $this->replyPermission,
            ]);
        } catch (AuthorizationException $exception) {
            $this->presentAlert(title: __('Post'), message: $exception->getMessage());
            return;
        }

        $draft?->delete();
        $this->reset(['poll', 'draftID', 'audience', 'replyPermission']);

        $this->dispatch('postSubmitted', ['content' => $this->content, 'attachments' => $this->attachments, 'meta' => $this->meta]);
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
        $user = auth()->user();

        if ($user === null) {
            return [];
        }

        return $user->feedMessageDrafts()
            ->with($this->draftParentLoader())
            ->scheduled($isScheduled)
            ->get()
            ->map(fn (FeedMessageDraft $draft) => $this->draftForClient($draft))
            ->all();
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
        $draft = auth()->user()?->feedMessageDrafts()
            ->with($this->draftParentLoader())
            ->find($id);
        $this->draftID = $draft?->id;

        return $draft === null ? null : $this->draftForClient($draft);
    }

    /**
     * Stops working on the opened draft.
     *
     * @return void
     */
    #[Renderless]
    public function leaveDraft(): void
    {
        $this->draftID = null;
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
        $user = auth()->user();

        if ($user === null) {
            $this->redirectRoute('sign-in', navigate: true);
            return false;
        }

        $isScheduled = isset($attributes['scheduled_at']);
        $title = $isScheduled ? __('Schedule Post') : __('Drafts');

        if ($user->isTimedOut()) {
            $this->presentAlert(title: $title, message: __('You can’t post while your account is timed out.'));
            return false;
        }

        $draft = $this->draft();
        $validator = Validator::make([
            ...$attributes,
            'parent_id' => $draft->parent_feed_message_id ?? $this->parentID,
            'is_reply' => $draft?->is_reply || $this->isReply,
            'is_reshare' => $draft?->is_reshare ?? false,
            'is_nsfw' => $draft?->is_nsfw ?? false,
            'is_spoiler' => $draft?->is_spoiler ?? false,
        ], FeedMessageDraft::rules($isScheduled));

        if ($validator->fails()) {
            $this->presentAlert(title: $title, message: $validator->errors()->first());
            return false;
        }

        if (FeedMessageDraft::keep($user, $validator->validated(), $draft) === null) {
            $this->presentAlert(title: $title, message: __('You can keep up to :x drafts and scheduled posts.', ['x' => FeedMessageDraft::MAX_DRAFTS_PER_USER]));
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
        auth()->user()?->feedMessageDrafts()->whereKey($id)->delete();

        if ($this->draftID === $id) {
            $this->draftID = null;
        }
    }

    /**
     * Returns the draft the user continues with.
     *
     * @return FeedMessageDraft|null
     */
    protected function draft(): ?FeedMessageDraft
    {
        return $this->draftID === null
            ? null
            : auth()->user()->feedMessageDrafts()->find($this->draftID);
    }

    /**
     * Returns the eager load of the message a draft replies to or quotes.
     *
     * @return array
     */
    protected function draftParentLoader(): array
    {
        return ['parentMessage' => fn ($query) => $query->withinAudienceOf(auth()->user())->with('user')];
    }

    /**
     * Returns what the composer shows of a draft.
     *
     * @param FeedMessageDraft $draft
     *
     * @return array
     */
    protected function draftForClient(FeedMessageDraft $draft): array
    {
        $parentMessage = $draft->parentMessage;
        [$content, $imageURLs] = $this->splitImages($draft->content ?? '');

        return [
            'id' => $draft->id,
            'content' => $content,
            'gifs' => array_map(fn (string $url) => ['url' => $url, 'previewUrl' => GifProxyUrl::display($url), 'description' => ''], $imageURLs),
            'mentions' => $draft->mentions ?? [],
            'poll' => $draft->poll,
            'audience' => $draft->audience->value,
            'replyPermission' => $draft->reply_permission->value,
            'scheduledAt' => $draft->scheduled_at?->timestamp,
            'updatedAt' => $draft->updated_at->timestamp,
            'parent' => $parentMessage === null ? null : [
                'isReply' => $draft->is_reply,
                'label' => $draft->is_reply
                    ? __('Replying to @:x', ['x' => $parentMessage->user->slug])
                    : __('Quoting @:x', ['x' => $parentMessage->user->slug]),
                'excerpt' => Str::limit($parentMessage->plainContent(), 140),
            ],
        ];
    }

    /**
     * Separates the image links at the end of the content from its text.
     *
     * @param string $content
     *
     * @return array
     */
    protected function splitImages(string $content): array
    {
        $lines = explode("\n", $content);
        $imageURLs = [];

        while (count($imageURLs) < FeedMessage::MAX_IMAGE_COUNT && preg_match('/^https?:\/\/\S+\.(?:gif|png|jpe?g|webp)(?:\?\S*)?$/i', trim(end($lines) ?: ''))) {
            array_unshift($imageURLs, trim(array_pop($lines)));
        }

        return [implode("\n", $lines), $imageURLs];
    }

    public function render()
    {
        return view('livewire.components.feed-message-composer');
    }
}
