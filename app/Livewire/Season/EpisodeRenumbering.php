<?php

namespace App\Livewire\Season;

use App\Models\Season;
use App\Services\EpisodeRenumberingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EpisodeRenumbering extends Component
{
    /**
     * The season whose episodes are renumbered.
     *
     * @var Season $season
     */
    #[Locked]
    public Season $season;

    /**
     * Whether the renumber dialog is open.
     *
     * @var bool $isRenumbering
     */
    public bool $isRenumbering = false;

    /**
     * The order the episodes are numbered in.
     *
     * @var string $order
     */
    public string $order = EpisodeRenumberingService::CURRENT_ORDER;

    /**
     * Whether the overall numbers continue from the earlier seasons.
     *
     * @var bool $isNumberingOverall
     */
    public bool $isNumberingOverall = true;

    /**
     * Why the episodes are renumbered.
     *
     * @var string $note
     */
    public string $note = '';

    /**
     * Prepare the component.
     *
     * @param Season $season
     *
     * @return void
     */
    public function mount(Season $season): void
    {
        abort_unless(auth()->user()?->can('edit-catalog'), 403);

        $this->season = $season;
    }

    /**
     * The episodes the renumbering changes.
     *
     * @return Collection
     */
    #[Computed]
    public function changes(): Collection
    {
        return app(EpisodeRenumberingService::class)->plan($this->season, $this->order, $this->isNumberingOverall);
    }

    /**
     * Ask how to renumber the episodes.
     *
     * @return void
     */
    #[On('start-episode-renumbering')]
    public function startRenumbering(): void
    {
        $this->resetErrorBag();
        $this->order = EpisodeRenumberingService::CURRENT_ORDER;
        $this->isNumberingOverall = true;
        $this->note = '';
        unset($this->changes);
        $this->isRenumbering = true;
    }

    /**
     * Renumber the episodes.
     *
     * @param EpisodeRenumberingService $episodeRenumberingService
     *
     * @return void
     * @throws ValidationException
     */
    public function renumber(EpisodeRenumberingService $episodeRenumberingService): void
    {
        $this->resetErrorBag();

        Validator::make(['order' => $this->order, 'note' => $this->note], [
            'order' => ['required', Rule::in([EpisodeRenumberingService::CURRENT_ORDER, EpisodeRenumberingService::AIRED_ORDER])],
            'note' => ['required', 'string', 'max:1000'],
        ])->validate();

        try {
            $count = $episodeRenumberingService->renumber($this->season, auth()->user(), $this->order, $this->isNumberingOverall, trim($this->note));
        } catch (AuthorizationException|HttpException $exception) {
            $this->addError('note', $exception->getMessage());
            return;
        }

        session()->flash('success', trans_choice('{0} The episodes were already numbered that way.|{1} 1 episode was renumbered.|[2,*] :count episodes were renumbered.', $count));
        $this->redirect(route('seasons.edit', [$this->season, 'section' => 'children']), navigate: true);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.season.episode-renumbering');
    }
}
