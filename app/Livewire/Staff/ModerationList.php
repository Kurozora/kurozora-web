<?php

namespace App\Livewire\Staff;

use App\Services\ModerationService;
use App\Support\ModeratedItemCards;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ModerationList extends Component
{
    use WithPagination;

    /**
     * The kinds of content moderators look after.
     *
     * @var array
     */
    const array KINDS = ModerationService::KINDS;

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
     * The search through the text.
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
     * The items matching the search, newest first.
     *
     * @return Paginator
     */
    #[Computed]
    public function items(): Paginator
    {
        return app(ModerationService::class)
            ->items($this->kind, $this->search)
            ->simplePaginate(self::PER_PAGE);
    }

    /**
     * The flags moderators can turn on and off for the kind, with their names.
     *
     * @return array
     */
    #[Computed]
    public function flags(): array
    {
        return ModeratedItemCards::flagsFor(self::KINDS[$this->kind]);
    }

    /**
     * Turn a flag of an item on or off.
     *
     * @param int    $itemID
     * @param string $flag
     *
     * @return void
     */
    public function toggleFlag(int $itemID, string $flag): void
    {
        abort_unless(auth()->user()?->can('moderate'), 403);
        abort_unless(array_key_exists($flag, $this->flags), 404);

        $item = app(ModerationService::class)->item($this->kind, $itemID);
        app(ModerationService::class)->setFlag($item, $flag, !$item->getAttribute($flag), auth()->user());
        unset($this->items);
    }

    /**
     * Replace the text of an item.
     *
     * @param int    $itemID
     * @param string $text
     *
     * @return bool
     *
     * @throws ValidationException
     */
    public function saveText(int $itemID, string $text): bool
    {
        abort_unless(auth()->user()?->can('moderate'), 403);

        app(ModerationService::class)->replaceText(app(ModerationService::class)->item($this->kind, $itemID), $text, auth()->user());
        unset($this->items);

        return true;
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

        app(ModerationService::class)->delete(app(ModerationService::class)->item($this->kind, $itemID));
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
            'cards' => array_values(ModeratedItemCards::make(collect($this->items->items()))),
        ]);
    }
}
