<?php

namespace App\Livewire\Profile;

use App\Traits\Web\Auth\ConfirmsPasswords;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Laravel\Passkeys\Actions\DeletePasskey;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class ManagePasskeysForm extends Component
{
    use ConfirmsPasswords;

    /**
     * The user's passkeys, newest first.
     *
     * @return Collection
     */
    #[Computed]
    public function passkeys(): Collection
    {
        return auth()->user()->passkeys()
            ->latest()
            ->get();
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
     * Asks the browser to add a passkey to the user's account.
     *
     * @return void
     */
    public function addPasskey(): void
    {
        $this->ensurePasswordIsConfirmed();

        $this->dispatch('passkey-registration-requested');
    }

    /**
     * Shows the passkey the browser just added.
     *
     * @return void
     */
    #[On('passkey-registered')]
    public function refreshPasskeys(): void
    {
        unset($this->passkeys);
        unset($this->identityMethods);
        unset($this->identityMethod);
    }

    /**
     * Removes the passkey with the given credential ID from the user's account.
     *
     * @param string        $credentialID
     * @param DeletePasskey $deletePasskey
     *
     * @return void
     */
    public function deletePasskey(string $credentialID, DeletePasskey $deletePasskey): void
    {
        $this->ensurePasswordIsConfirmed();

        $passkey = auth()->user()->passkeys()
            ->where('credential_id', '=', $credentialID)
            ->firstOrFail();

        $deletePasskey(auth()->user(), $passkey);

        $this->refreshPasskeys();
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.profile.manage-passkeys-form');
    }
}
