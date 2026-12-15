<?php

namespace App\Traits\Livewire;

use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

trait WithScrollPagination
{
    use WithPagination;
    use WithoutUrlPagination;

    /**
     * The earliest page in the list.
     *
     * @var int $firstPage
     */
    #[Locked]
    public int $firstPage = 1;

    /**
     * The latest page in the list.
     *
     * @var int $lastPage
     */
    #[Locked]
    public int $lastPage = 1;

    /**
     * Whether the page being rendered goes before the list.
     *
     * @var bool $isLoadingPrevious
     */
    #[Locked]
    public bool $isLoadingPrevious = false;

    /**
     * Starts the list at the page the link asks for.
     *
     * @return void
     */
    public function mountWithScrollPagination(): void
    {
        $this->firstPage = $this->getPage();
        $this->lastPage = $this->firstPage;
    }

    /**
     * Loads the page after the list.
     *
     * @return void
     */
    public function loadMore(): void
    {
        $this->isLoadingPrevious = false;
        $this->lastPage++;
        $this->setPage($this->lastPage);
    }

    /**
     * Loads the page before the list.
     *
     * @return void
     */
    public function loadPrevious(): void
    {
        if ($this->firstPage <= 1) {
            $this->skipRender();
            return;
        }

        $this->isLoadingPrevious = true;
        $this->firstPage--;
        $this->setPage($this->firstPage);
    }

    /**
     * Whether the rendered page starts the list.
     *
     * @return bool
     */
    #[Computed]
    public function startsList(): bool
    {
        return $this->isLoadingPrevious || $this->firstPage === $this->lastPage;
    }

    /**
     * Whether the rendered page ends the list.
     *
     * @return bool
     */
    #[Computed]
    public function endsList(): bool
    {
        return !$this->isLoadingPrevious;
    }
}
