<?php

namespace App\Livewire\Profile;

use App\Models\LibraryEmbed;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class ManageLibraryEmbedsForm extends Component
{
    /**
     * The user's library embeds.
     *
     * @return Collection
     */
    #[Computed]
    public function libraryEmbeds(): Collection
    {
        return auth()->user()->libraryEmbeds()
            ->orderBy('id')
            ->get();
    }

    /**
     * Adds an embed of the anime the user is watching and opens its settings.
     *
     * @return void
     * @throws ValidationException
     */
    public function addEmbed(): void
    {
        $this->resetErrorBag('embeds');

        if ($this->libraryEmbeds->count() >= LibraryEmbed::MAXIMUM_EMBEDS) {
            throw ValidationException::withMessages([
                'embeds' => __('You can add up to :x embeds.', ['x' => LibraryEmbed::MAXIMUM_EMBEDS]),
            ]);
        }

        $libraryEmbed = auth()->user()->libraryEmbeds()->create();

        unset($this->libraryEmbeds);

        $this->dispatch('settings-load', url: route('profile.settings.library.embed', $libraryEmbed));
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.profile.manage-library-embeds-form');
    }
}
