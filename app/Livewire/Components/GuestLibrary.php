<?php

namespace App\Livewire\Components;

use App\Http\Requests\MergeLocalLibraryRequest;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class GuestLibrary extends Component
{
    /**
     * The kind of the listed titles.
     *
     * @var int $kind
     */
    #[Locked]
    public int $kind;

    /**
     * The library status of the listed titles.
     *
     * @var int|null $status
     */
    #[Locked]
    public ?int $status = null;

    /**
     * The name of the component that lists the titles.
     *
     * @var string $results
     */
    #[Locked]
    public string $results;

    /**
     * The parameters of the component that lists the titles.
     *
     * @var array $options
     */
    #[Locked]
    public array $options;

    /**
     * Whether the browser's titles are loaded.
     *
     * @var bool $isLoaded
     */
    #[Locked]
    public bool $isLoaded = false;

    /**
     * The slugs of the browser's titles.
     *
     * @var array $slugs
     */
    protected array $slugs = [];

    /**
     * Prepare the component.
     *
     * @param int      $kind
     * @param string   $results
     * @param array    $options
     * @param int|null $status
     *
     * @return void
     */
    public function mount(int $kind, string $results, array $options, ?int $status = null): void
    {
        $this->kind = $kind;
        $this->results = $results;
        $this->options = $options;
        $this->status = $status;
    }

    /**
     * Lists the titles the browser keeps.
     *
     * @param array $slugs
     *
     * @return void
     */
    public function load(array $slugs): void
    {
        $this->slugs = array_slice(array_values(array_filter($slugs, is_string(...))), 0, MergeLocalLibraryRequest::MAX_ENTRIES);
        $this->isLoaded = true;
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.guest-library', [
            'parameters' => $this->options + ['parameters' => ['slugs' => $this->slugs, 'kind' => $this->kind]],
        ]);
    }
}
