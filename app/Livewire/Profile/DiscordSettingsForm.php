<?php

namespace App\Livewire\Profile;

use App\Enums\DiscordActivityName;
use App\Enums\DiscordPresenceImage;
use App\Models\DiscordConnection;
use App\Models\UserSetting;
use App\Services\DiscordService;
use App\Traits\Web\Auth\ConfirmsPasswords;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class DiscordSettingsForm extends Component
{
    use ConfirmsPasswords;

    /**
     * Whether Discord shows what the user watches.
     *
     * @var bool
     */
    public bool $isEnabled;

    /**
     * The large image Discord shows.
     *
     * @var int|string
     */
    public int|string $presenceImage;

    /**
     * The activity name Discord shows.
     *
     * @var int|string
     */
    public int|string $activityName;

    /**
     * Prepare the component.
     *
     * @return void
     */
    public function mount(): void
    {
        $settings = auth()->user()->settings()->first() ?? new UserSetting();

        $this->isEnabled = $settings->discord_rich_presence_enabled;
        $this->presenceImage = (int) $settings->discord_presence_image;
        $this->activityName = (int) $settings->discord_activity_name;
    }

    /**
     * The user's connected Discord account.
     *
     * @return DiscordConnection|null
     */
    #[Computed]
    public function discordConnection(): ?DiscordConnection
    {
        return auth()->user()->discordConnection;
    }

    /**
     * Whether a recent confirmation skips asking again.
     *
     * @return bool
     */
    protected function reusesPasswordConfirmation(): bool
    {
        return false;
    }

    /**
     * Sends the user to Discord to connect their account.
     *
     * @return void
     */
    public function connectDiscord(): void
    {
        $this->ensurePasswordIsConfirmed();

        $this->redirectRoute('discord.connect');
    }

    /**
     * Disconnects the user's Discord account.
     *
     * @param DiscordService $discordService
     *
     * @return void
     */
    public function disconnectDiscord(DiscordService $discordService): void
    {
        $this->ensurePasswordIsConfirmed();

        $discordService->disconnect(auth()->user());

        unset($this->discordConnection);
    }

    /**
     * Save the changed setting.
     *
     * @param string $property
     *
     * @return void
     */
    public function updated(string $property): void
    {
        if (!in_array($property, ['isEnabled', 'presenceImage', 'activityName'], true)) {
            return;
        }

        $this->validate([
            'isEnabled' => ['bail', 'boolean'],
            'presenceImage' => ['bail', 'required', 'integer', new EnumValue(DiscordPresenceImage::class, false)],
            'activityName' => ['bail', 'required', 'integer', new EnumValue(DiscordActivityName::class, false)],
        ]);

        auth()->user()->settings()->firstOrCreate()->update([
            'discord_rich_presence_enabled' => $this->isEnabled,
            'discord_presence_image' => (int) $this->presenceImage,
            'discord_activity_name' => (int) $this->activityName,
        ]);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.profile.discord-settings-form');
    }
}
