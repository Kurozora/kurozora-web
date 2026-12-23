<?php

namespace App\Http\Controllers\Web;

use App\Enums\MediaCollection;
use App\Http\Controllers\Controller;
use App\Livewire\Staff\ContentList;
use App\Models\AppStoreEvent;
use App\Services\StaffContentService;
use App\Support\EntryPresentation;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

class StaffContentController extends Controller
{
    /**
     * Show the list of the app content of a kind.
     *
     * @param string $kind
     *
     * @return Application|Factory|View
     */
    public function index(string $kind): Application|Factory|View
    {
        abort_unless(auth()->user()?->can(StaffContentService::gateOf($kind)), 403);

        return view('staff.content-index', [
            'kind' => $kind,
            'title' => ContentList::titleOf($kind),
        ]);
    }

    /**
     * Show the page adding app content of a kind.
     *
     * @param string $kind
     *
     * @return Application|Factory|View
     */
    public function create(string $kind): Application|Factory|View
    {
        abort_unless(auth()->user()?->can(StaffContentService::gateOf($kind)), 403);

        return view('staff.content-form', [
            'kind' => $kind,
            'title' => ContentList::newTitleOf($kind),
            'formComponent' => $this->formComponent($kind),
            'formParameters' => [],
        ]);
    }

    /**
     * Show the page editing a piece of app content.
     *
     * @param string $kind
     * @param string $id
     *
     * @return Application|Factory|View
     */
    public function edit(string $kind, string $id): Application|Factory|View
    {
        abort_unless(auth()->user()?->can(StaffContentService::gateOf($kind)), 403);

        $modelClass = StaffContentService::KINDS[$kind];
        /** @var Model $record */
        $record = $modelClass::withoutGlobalScopes()->findOrFail((int) $id);

        if ($record instanceof AppStoreEvent) {
            return view('staff.app-store-event', [
                'appStoreEvent' => $record->load(['model' => fn ($morphTo) => $morphTo->withoutGlobalScopes()->with(['translation', ...EntryPresentation::withImages(MediaCollection::Poster)]), 'creator']),
            ]);
        }

        return view('staff.content-form', [
            'kind' => $kind,
            'title' => $this->titleOf($record),
            'formComponent' => $this->formComponent($kind),
            'formParameters' => [$this->parameterName($kind) => $record],
        ]);
    }

    /**
     * The name of the form component of a kind.
     *
     * @param string $kind
     *
     * @return string
     */
    private function formComponent(string $kind): string
    {
        return match ($kind) {
            'explore-categories' => 'staff.content.explore-category-form',
            'editorials' => 'staff.content.editorial-form',
            'achievements' => 'staff.content.achievement-form',
            'app-themes' => 'staff.content.app-theme-form',
            'kotodama-words' => 'staff.content.kotodama-word-form',
            'kotodama-puzzles' => 'staff.content.kotodama-puzzle-form',
            'store-products' => 'staff.content.store-product-form',
            default => 'staff.content.app-store-event-form',
        };
    }

    /**
     * The name the form component of a kind takes its record by.
     *
     * @param string $kind
     *
     * @return string
     */
    private function parameterName(string $kind): string
    {
        return match ($kind) {
            'explore-categories' => 'exploreCategory',
            'editorials' => 'editorial',
            'achievements' => 'achievement',
            'app-themes' => 'appTheme',
            'kotodama-words' => 'word',
            'kotodama-puzzles' => 'dailyPuzzle',
            default => 'storeProduct',
        };
    }

    /**
     * The title of a record's edit page.
     *
     * @param Model $record
     *
     * @return string
     */
    private function titleOf(Model $record): string
    {
        $name = $record->getAttribute('title')
            ?? $record->getAttribute('name')
            ?? (filled($record->getAttribute('answer')) ? mb_strtoupper($record->getAttribute('answer')) : null)
            ?? $record->getAttribute('puzzle_number')
            ?? $record->getKey();

        return __('Edit :x', ['x' => is_string($name) ? $name : '#' . $name]);
    }
}
