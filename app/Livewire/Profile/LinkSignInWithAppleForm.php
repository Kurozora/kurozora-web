<?php

namespace App\Livewire\Profile;

use App\Traits\Web\Auth\ConfirmsPasswords;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class LinkSignInWithAppleForm extends Component
{
    use ConfirmsPasswords;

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
     * Sends the user to Apple to turn on Sign in with Apple for their account.
     *
     * @return void
     */
    public function linkSignInWithApple(): void
    {
        $this->ensurePasswordIsConfirmed();

        $this->redirectRoute('siwa.link');
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.profile.link-sign-in-with-apple-form');
    }
}
