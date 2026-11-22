<?php

namespace App\View\Components\Episode;

use App\Enums\MediaCollection;
use App\Models\Episode;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ShareSection extends Component
{
    /**
     * The link of the episode.
     *
     * @var string $link
     */
    public string $link;

    /**
     * The embed link of the episode.
     *
     * @var string $embedLink
     */
    public string $embedLink;

    /**
     * The title of the episode.
     *
     * @var string $title
     */
    public string $title;

    /**
     * The banner of the episode.
     *
     * @var string|null $imageUrl
     */
    public ?string $imageUrl;

    /**
     * Create a new component instance.
     *
     * @param Episode $episode
     */
    public function __construct(Episode $episode)
    {
        $this->link = route('episodes.details', $episode);
        $this->embedLink = route('embed.episodes', $episode);
        $this->title = $episode->title;
        $this->imageUrl = $episode->getFirstMediaFullUrl(MediaCollection::Banner())
            ?? $episode->anime()->withoutGlobalScopes()->first()?->getFirstMediaFullUrl(MediaCollection::Banner());
    }

    /**
     * Get the view that represents the component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('components.episode.share-section');
    }
}
