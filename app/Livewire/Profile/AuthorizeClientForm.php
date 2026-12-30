<?php

namespace App\Livewire\Profile;

use App\Helpers\IdentityConfirmation;
use App\Models\APIClientToken;
use App\Models\User;
use App\Services\AccountSwitcherService;
use App\Services\AuthorizationCodeService;
use App\Services\ImpersonationService;
use App\Traits\Web\Auth\ConfirmsIdentity;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class AuthorizeClientForm extends Component
{
    use ConfirmsIdentity;

    /**
     * The ID of the client that asks to be signed in.
     *
     * @var string
     */
    #[Locked]
    public string $clientID;

    /**
     * The challenge only the client can answer.
     *
     * @var string
     */
    #[Locked]
    public string $codeChallenge;

    /**
     * The slug of the account to connect.
     *
     * @var string
     */
    public string $account = '';

    /**
     * Whether the user is asked to confirm it's them.
     *
     * @var bool
     */
    public bool $confirmingConnection = false;

    /**
     * The password of the account to connect.
     *
     * @var string
     */
    public string $password = '';

    /**
     * Prepare the component.
     *
     * @param APIClientToken $client
     * @param string         $codeChallenge
     *
     * @return void
     */
    public function mount(APIClientToken $client, string $codeChallenge): void
    {
        $this->clientID = $client->identifier;
        $this->codeChallenge = $codeChallenge;
        $this->account = auth()->user()->slug;
    }

    /**
     * The client that asks to be signed in.
     *
     * @return APIClientToken
     */
    #[Computed]
    public function client(): APIClientToken
    {
        return APIClientToken::where('identifier', '=', $this->clientID)->firstOrFail();
    }

    /**
     * The accounts that can be connected.
     *
     * @return Collection
     */
    #[Computed]
    public function accounts(): Collection
    {
        return app(AccountSwitcherService::class)->authors();
    }

    /**
     * The accounts that need signing in to again.
     *
     * @return Collection
     */
    #[Computed]
    public function signedOutAccounts(): Collection
    {
        return app(AccountSwitcherService::class)->accounts()->diff($this->accounts);
    }

    /**
     * The user who confirms it's them.
     *
     * @return User
     */
    protected function identityUser(): User
    {
        return $this->accounts->firstWhere('slug', '=', $this->account) ?? abort(403);
    }

    /**
     * Start signing the client in to the chosen account.
     *
     * @return void
     * @throws ValidationException
     */
    public function confirmConnection(): void
    {
        $this->resetErrorBag();

        $this->password = '';

        if ($this->hasJustSignedIn()) {
            $this->connect();
            return;
        }

        $this->dispatch('confirming-client-authorization');

        $this->confirmingConnection = true;
    }

    /**
     * Sign the client in to the chosen account.
     *
     * @return void
     * @throws ValidationException
     */
    public function connect(): void
    {
        abort_if(app(ImpersonationService::class)->isImpersonating(), 403);

        $this->resetErrorBag();

        if (!$this->hasJustSignedIn()) {
            $this->ensureIdentityIsConfirmed($this->password);
        }

        $code = app(AuthorizationCodeService::class)->issueCode($this->identityUser(), $this->client, $this->codeChallenge);

        $this->redirect(route('oauth.authorize.status', ['status' => 'finish', 'client_id' => $this->clientID]) . '#code=' . $code);
    }

    /**
     * Whether the user just signed in to the chosen account.
     *
     * @return bool
     */
    private function hasJustSignedIn(): bool
    {
        return $this->identityUser()->is(auth()->user()) && IdentityConfirmation::justSignedIn();
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.profile.authorize-client-form');
    }
}
