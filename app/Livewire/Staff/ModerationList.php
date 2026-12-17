<?php

namespace App\Livewire\Staff;

use App\Models\Comment;
use App\Models\FeedMessage;
use App\Models\MediaRating;
use App\Models\ParentalGuideEntry;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ModerationList extends Component
{
    use WithPagination;

    /**
     * The kinds of content the page lists.
     *
     * @var array
     */
    const array KINDS = [
        'reviews' => MediaRating::class,
        'feed-messages' => FeedMessage::class,
        'comments' => Comment::class,
        'parental-guide' => ParentalGuideEntry::class,
    ];

    /**
     * The most items a page lists.
     *
     * @var int
     */
    const int PER_PAGE = 30;

    /**
     * The kind of content listed.
     *
     * @var string $kind
     */
    #[Locked]
    public string $kind;

    /**
     * The search in the text.
     *
     * @var string $search
     */
    public string $search = '';

    /**
     * Prepare the component.
     *
     * @param string $kind
     *
     * @return void
     */
    public function mount(string $kind): void
    {
        abort_unless(array_key_exists($kind, self::KINDS), 404);
        abort_unless(auth()->user()?->can('moderate'), 403);

        $this->kind = $kind;
    }

    /**
     * Start from the first page when the search changes.
     *
     * @return void
     */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * The newest items matching the search.
     *
     * @return Paginator
     */
    #[Computed]
    public function items(): Paginator
    {
        $modelClass = self::KINDS[$this->kind];
        $column = $this->textColumn();
        $search = trim($this->search);

        return $modelClass::withoutGlobalScopes()
            ->with('user:id,username,slug')
            ->when(method_exists($modelClass, 'bootSoftDeletes'), fn ($query) => $query->whereNull('deleted_at'))
            ->when($this->kind === 'reviews', fn ($query) => $query->whereNotNull('description')->where('description', '<>', ''))
            ->when($search !== '', fn ($query) => $query->where($column, 'like', '%' . addcslashes($search, '%_\\') . '%'))
            ->orderByDesc('id')
            ->simplePaginate(self::PER_PAGE);
    }

    /**
     * Delete an item.
     *
     * @param int $itemID
     *
     * @return void
     */
    public function delete(int $itemID): void
    {
        abort_unless(auth()->user()?->can('moderate'), 403);

        $modelClass = self::KINDS[$this->kind];
        $modelClass::withoutGlobalScopes()->findOrFail($itemID)->delete();
        unset($this->items);
    }

    /**
     * The title of the list of a kind.
     *
     * @param string $kind
     *
     * @return string
     */
    public static function titleOf(string $kind): string
    {
        return match ($kind) {
            'reviews' => __('Reviews'),
            'feed-messages' => __('Feed Messages'),
            'comments' => __('Comments'),
            default => __('Parental Guide'),
        };
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.moderation-list', [
            'textOf' => fn (Model $item) => (string) $item->getAttribute($this->textColumn()),
        ]);
    }

    /**
     * The column holding an item's text.
     *
     * @return string
     */
    private function textColumn(): string
    {
        return match ($this->kind) {
            'reviews' => 'description',
            'parental-guide' => 'reason',
            default => 'content',
        };
    }
}
