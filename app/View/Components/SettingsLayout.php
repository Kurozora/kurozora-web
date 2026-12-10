<?php

namespace App\View\Components;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class SettingsLayout extends Component
{
    /**
     * The key of the settings row the page belongs to.
     *
     * @var string|null
     */
    public ?string $active;

    /**
     * Whether the page is the settings list itself.
     *
     * @var bool
     */
    public bool $isIndex;

    /**
     * The title of the page.
     *
     * @var string|null
     */
    public ?string $pageTitle;

    /**
     * Whether the layout shows the page's header.
     *
     * @var bool
     */
    public bool $showsHeader;

    /**
     * The URL of the page one level up.
     *
     * @var string|null
     */
    public ?string $backUrl;

    /**
     * The title of the page one level up.
     *
     * @var string|null
     */
    public ?string $backLabel;

    /**
     * The name of the settings icon shown above the page's title.
     *
     * @var string|null
     */
    public ?string $headerImage;

    /**
     * The name of the brand icon shown above the page's title.
     *
     * @var string|null
     */
    public ?string $headerBrand;

    /**
     * The description shown below the page's title.
     *
     * @var string|null
     */
    public ?string $headerDescription;

    /**
     * The URL of the Learn More link below the page's description.
     *
     * @var string|null
     */
    public ?string $headerLinkUrl;

    /**
     * Whether the settings overlay asked for the page's pane alone.
     *
     * @var bool
     */
    public bool $rendersPaneOnly;

    /**
     * Create a new component instance.
     *
     * @param string|null $active
     * @param bool        $isIndex
     * @param string|null $pageTitle
     * @param bool        $showsHeader
     * @param string|null $backUrl
     * @param string|null $backLabel
     * @param string|null $headerImage
     * @param string|null $headerBrand
     * @param string|null $headerDescription
     * @param string|null $headerLinkUrl
     */
    public function __construct(?string $active = null, bool $isIndex = false, ?string $pageTitle = null, bool $showsHeader = true, ?string $backUrl = null, ?string $backLabel = null, ?string $headerImage = null, ?string $headerBrand = null, ?string $headerDescription = null, ?string $headerLinkUrl = null)
    {
        $this->active = $active;
        $this->isIndex = $isIndex;
        $this->pageTitle = $pageTitle;
        $this->showsHeader = $showsHeader;
        $this->backUrl = $backUrl;
        $this->backLabel = $backLabel;
        $this->headerImage = $headerImage;
        $this->headerBrand = $headerBrand;
        $this->headerDescription = $headerDescription;
        $this->headerLinkUrl = $headerLinkUrl;
        $this->rendersPaneOnly = request()->hasHeader('X-Settings-Pane');
    }

    /**
     * Get the view / contents that represents the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('components.layouts.settings');
    }
}
