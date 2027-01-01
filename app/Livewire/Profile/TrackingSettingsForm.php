<?php

namespace App\Livewire\Profile;

use App\Models\UserSetting;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;
use Livewire\Component;

class TrackingSettingsForm extends Component
{
    /**
     * How much of an episode has to play before it's watched, in percent.
     *
     * @var int|string
     */
    public int|string $scrobbleThreshold;

    /**
     * Whether a title is marked as completed once its last episode is tracked.
     *
     * @var bool
     */
    public bool $completesTitles;

    /**
     * Prepare the component.
     *
     * @return void
     */
    public function mount(): void
    {
        $settings = auth()->user()->settings()->first() ?? new UserSetting();

        $this->scrobbleThreshold = (int) $settings->scrobble_threshold;
        $this->completesTitles = $settings->completes_titles ?? true;
    }

    /**
     * Save the watched threshold.
     *
     * @return void
     */
    public function updatedScrobbleThreshold(): void
    {
        $this->validate(['scrobbleThreshold' => ['bail', 'required', 'integer', 'min:80', 'max:100']]);

        auth()->user()->settings()->firstOrCreate()->update(['scrobble_threshold' => (int) $this->scrobbleThreshold]);
    }

    /**
     * Save whether finished titles are marked as completed.
     *
     * @return void
     */
    public function updatedCompletesTitles(): void
    {
        auth()->user()->settings()->firstOrCreate()->update(['completes_titles' => $this->completesTitles]);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.profile.tracking-settings-form');
    }
}
