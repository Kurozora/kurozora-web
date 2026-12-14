<?php

namespace App\Livewire\Components;

use App\Models\Video;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class FeaturedTrailer extends Component
{
    /**
     * The trailer in the player.
     *
     * @var Video $video
     */
    #[Locked]
    public Video $video;

    /**
     * Prepare the component.
     *
     * @param Video $video
     *
     * @return void
     */
    public function mount(Video $video): void
    {
        $this->video = $video;
    }

    /**
     * Shows the details of the trailer the player switched to.
     *
     * @param int $id
     *
     * @return void
     */
    #[On('trailer-featured')]
    public function feature(int $id): void
    {
        $this->video = Video::where('videoable_type', '=', $this->video->videoable_type)
            ->findOrFail($id);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        $this->video->loadMissing('videoable');
        $this->video->videoable?->loadMissing([
            'genres',
            'media',
            'mediaStat',
            'translation',
            'library' => function ($query) {
                $query->where('user_id', '=', auth()->id());
            },
        ]);

        return view('livewire.components.featured-trailer');
    }
}
