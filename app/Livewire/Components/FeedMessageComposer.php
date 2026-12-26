<?php

namespace App\Livewire\Components;

use App\Models\EmojiPack;
use App\Models\FeedMessage;
use App\Models\StickerPack;
use App\Models\UserFavoriteGif;
use App\Services\GifSearchService;
use App\Support\GifProxyUrl;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class FeedMessageComposer extends Component
{
    use WithFileUploads;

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
     * The rules of the component.
     *
     * @return string[][]
     */
    protected function rules(): array
    {
        return [
            'content' => ['bail', 'string', 'min:1', 'max:' . FeedMessage::maxContentLength()],
            'attachments.*' => 'image|max:2048'
        ];
    }

    /**
     * Prepare the component.
     *
     * @param FeedMessage|null $parentMessage
     *
     * @return void
     */
    public function mount(?FeedMessage $parentMessage = null): void
    {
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
     * The sticker packs available to the signed-in user.
     *
     * @return Collection
     */
    #[Computed]
    public function availableStickerPacks(): Collection
    {
        return StickerPack::with('stickers')
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (StickerPack $pack) => $pack->isAvailableFor(auth()->user()))
            ->values();
    }

    /**
     * The emoji packs available to the signed-in user.
     *
     * @return Collection
     */
    #[Computed]
    public function availableEmojiPacks(): Collection
    {
        return EmojiPack::with('emoji')
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (EmojiPack $pack) => $pack->isAvailableFor(auth()->user()))
            ->values();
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
        if (!auth()->check()) {
            return [];
        }

        return auth()->user()->favoriteGifs()
            ->latest()
            ->get()
            ->map(fn (UserFavoriteGif $gif) => [
                'id' => (string) $gif->id,
                'url' => $gif->url,
                'previewUrl' => GifProxyUrl::display($gif->url),
                'description' => $gif->description ?? '',
            ])
            ->all();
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
        if (!auth()->check()) {
            return false;
        }

        $existing = auth()->user()->favoriteGifs()->where('url', $gif['url'])->first();

        if ($existing !== null) {
            $existing->delete();
            return false;
        }

        auth()->user()->favoriteGifs()->create([
            'url' => $gif['url'],
            'description' => $gif['description'] ?? null,
        ]);

        return true;
    }

    /**
     * Post the message, or the reply to the parent message.
     *
     * @return void
     * @throws AuthorizationException
     */
    public function submit(): void
    {
        if (!auth()->check()) {
            $this->redirectRoute('sign-in', navigate: true);
            return;
        }

        $this->validate();

        FeedMessage::createFor(auth()->user(), [
            'parent_id' => $this->parentID,
            'content' => $this->content,
            'is_reply' => $this->isReply,
            'mentions' => $this->mentions,
        ]);

        $this->dispatch('postSubmitted', ['content' => $this->content, 'attachments' => $this->attachments, 'meta' => $this->meta]);
    }

    public function render()
    {
        return view('livewire.components.feed-message-composer');
    }
}
