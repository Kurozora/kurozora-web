<?php

namespace App\Livewire\Components;

use App\Enums\InCommonSection;
use App\Enums\RatingComparison;
use App\Models\User;
use App\Services\TasteMatchService;
use App\Traits\Livewire\WithScrollPagination;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;

class InCommonTitles extends Component
{
    use WithScrollPagination;

    /**
     * The user the viewer is compared with.
     *
     * @var User $user
     */
    #[Locked]
    public User $user;

    /**
     * The name of the section in links.
     *
     * @var string $section
     */
    #[Locked]
    public string $section;

    /**
     * The page's validated query string, without the page.
     *
     * @var array $query
     */
    #[Locked]
    public array $query;

    /**
     * Prepare the component.
     *
     * @param User   $user
     * @param string $section
     * @param array  $query
     *
     * @return void
     */
    public function mount(User $user, string $section, array $query): void
    {
        $this->user = $user;
        $this->section = $section;
        $this->query = $query;
    }

    /**
     * The page of titles loaded last.
     *
     * @return Paginator
     */
    #[Computed]
    public function entries(): Paginator
    {
        $tasteMatch = TasteMatchService::between($this->user, auth()->user());
        $section = InCommonSection::fromSlug($this->section);
        $criteria = $tasteMatch->criteria($section, new Request($this->query));
        $rows = $tasteMatch->compared($tasteMatch->search($section, $criteria), RatingComparison::fromSlug($this->query['compare'] ?? null));

        return $tasteMatch->paginate($rows, $criteria->perPage, $this->getPage())
            ->withPath(Livewire::originalUrl())
            ->appends($this->query);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.in-common-titles');
    }
}
