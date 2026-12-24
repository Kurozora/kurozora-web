<?php

namespace App\Livewire\Profile;

use App\Models\PatreonConnection;
use App\Services\PatreonService;
use App\Traits\Web\Auth\ConfirmsPasswords;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class ConnectPatreonForm extends Component
{
    use ConfirmsPasswords;

    /**
     * The user's connected Patreon account.
     *
     * @return PatreonConnection|null
     */
    #[Computed]
    public function patreonConnection(): ?PatreonConnection
    {
        return auth()->user()->patreonConnection;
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
     * Sends the user to Patreon to connect their account.
     *
     * @return void
     */
    public function connectPatreon(): void
    {
        $this->ensurePasswordIsConfirmed();

        $this->redirectRoute('patreon.connect');
    }

    /**
     * Disconnects the user's Patreon account.
     *
     * @param PatreonService $patreonService
     *
     * @return void
     */
    public function disconnectPatreon(PatreonService $patreonService): void
    {
        $this->ensurePasswordIsConfirmed();

        $patreonService->disconnect(auth()->user());

        unset($this->patreonConnection);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.profile.connect-patreon-form');
    }
}
