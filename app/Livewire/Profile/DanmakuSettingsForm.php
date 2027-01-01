<?php

namespace App\Livewire\Profile;

use App\Models\UserSetting;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;
use Livewire\Component;

class DanmakuSettingsForm extends Component
{
    /**
     * The size of the comments, in percent.
     *
     * @var int|string
     */
    public int|string $size;

    /**
     * The speed of the comments, in percent.
     *
     * @var int|string
     */
    public int|string $speed;

    /**
     * The opacity of the comments, in percent.
     *
     * @var int|string
     */
    public int|string $opacity;

    /**
     * Prepare the component.
     *
     * @return void
     */
    public function mount(): void
    {
        $settings = auth()->user()?->settings()->first() ?? new UserSetting();

        $this->fill($settings->danmakuLook());
    }

    /**
     * Save the look of the comments.
     *
     * @return void
     */
    public function updated(): void
    {
        $this->validate([
            'size' => ['bail', 'required', 'integer', 'min:50', 'max:200'],
            'speed' => ['bail', 'required', 'integer', 'min:50', 'max:200'],
            'opacity' => ['bail', 'required', 'integer', 'min:20', 'max:100'],
        ]);

        auth()->user()?->settings()->firstOrCreate()->update([
            'danmaku_size' => (int) $this->size,
            'danmaku_speed' => (int) $this->speed,
            'danmaku_opacity' => (int) $this->opacity,
        ]);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.profile.danmaku-settings-form');
    }
}
