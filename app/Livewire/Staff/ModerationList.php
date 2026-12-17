<?php

namespace App\Livewire\Staff;

use App\Models\Comment;
use App\Models\FeedMessage;
use App\Models\MediaRating;
use App\Models\ParentalGuideEntry;
use App\Models\Report;
use App\Support\ModeratedItemCards;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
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
        $modelClass = self::KINDS[$this->kind];
        /** @var Model $model */
        $model = new $modelClass;
        $column = ModeratedItemCards::textColumn($modelClass);
        $search = trim($this->search);

        return ModeratedItemCards::whereWithinTvRating($modelClass::withoutGlobalScopes(), $modelClass)
            ->select($model->qualifyColumn('*'))
            ->selectSub(
                DB::table(Report::TABLE_NAME)
                    ->selectRaw('COUNT(*)')
                    ->where('reportable_type', '=', $model->getMorphClass())
                    ->whereColumn('reportable_id', $model->qualifyColumn('id'))
                    ->whereNull('resolved_at'),
                'open_reports_count'
            )
            ->with(ModeratedItemCards::eagerLoads($modelClass))
            ->when(method_exists($modelClass, 'bootSoftDeletes'), fn ($query) => $query->whereNull($model->qualifyColumn('deleted_at')))
            ->when($this->kind === 'reviews', fn ($query) => $query->whereNotNull('description')->where('description', '<>', ''))
            ->when($search !== '', fn ($query) => $query->where($column, 'like', '%' . addcslashes($search, '%_\\') . '%'))
            ->orderByDesc($model->qualifyColumn('id'))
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

        $modelClass = self::KINDS[$this->kind];
        $item = $modelClass::withoutGlobalScopes()->findOrFail($itemID);

        if ($item instanceof MediaRating && $flag === 'is_elevated') {
            $item->setElevated(!$item->is_elevated, auth()->user());
        } else {
            $item->update([$flag => !$item->getAttribute($flag)]);
        }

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

        $modelClass = self::KINDS[$this->kind];
        ModeratedItemCards::replaceText($modelClass::withoutGlobalScopes()->findOrFail($itemID), $text, auth()->user());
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
            'cards' => array_values(ModeratedItemCards::make(collect($this->items->items()))),
        ]);
    }
}
