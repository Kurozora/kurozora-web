<?php

namespace App\Livewire\Components;

use App\Models\FeedMessage;
use App\Services\GifSearchService;
use Illuminate\Auth\Access\AuthorizationException;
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
     * Searches for GIFs matching the given query.
     *
     * @param string           $query
     * @param GifSearchService $gifSearchService
     *
     * @return array
     */
    public function searchGifs(string $query, GifSearchService $gifSearchService): array
    {
        if (trim($query) === '') {
            return [];
        }

        return $gifSearchService->search($query, 12);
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
