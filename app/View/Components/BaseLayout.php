<?php

namespace App\View\Components;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class BaseLayout extends Component
{
    /**
     * Whether the page shows the site's navigation and footer.
     *
     * @var bool
     */
    public bool $showsNavigation;

    /**
     * Create a new component instance.
     *
     * @param bool $showsNavigation
     */
    public function __construct(bool $showsNavigation = true)
    {
        $this->showsNavigation = $showsNavigation;
    }

    /**
     * Get the view / contents that represents the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('components.layouts.base');
    }
}
