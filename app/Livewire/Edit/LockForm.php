<?php

namespace App\Livewire\Edit;

use App\Enums\ContributionFieldLocation;
use App\Enums\LockScope;
use App\Services\ContributionService;
use Illuminate\Database\Eloquent\Model;
use App\Support\ContributionFormatter;
use App\Traits\Web\Auth\ConfirmsIdentity;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LockForm extends Component
{
    use ConfirmsIdentity;

    /**
     * The value of the field choice that locks the whole entry.
     *
     * @var string
     */
    const string WHOLE_TITLE = '*';

    /**
     * The entry being locked.
     *
     * @var Model $entry
     */
    #[Locked]
    public Model $entry;

    /**
     * The field to lock.
     *
     * @var string $field
     */
    public string $field = '';

    /**
     * Whether the lock keeps importers out.
     *
     * @var bool $blocksImporters
     */
    public bool $blocksImporters = true;

    /**
     * Whether the lock makes contributors' changes wait for review.
     *
     * @var bool $blocksContributors
     */
    public bool $blocksContributors = false;

    /**
     * Why the field is locked.
     *
     * @var string $reason
     */
    public string $reason = '';

    /**
     * Whether locking the whole entry is being confirmed.
     *
     * @var bool $confirmingWholeTitleLock
     */
    public bool $confirmingWholeTitleLock = false;

    /**
     * The user's current password.
     *
     * @var string $password
     */
    public string $password = '';

    /**
     * Lock the field, or ask to confirm it's them before locking the whole entry.
     *
     * @param ContributionService $contributionService
     *
     * @return void
     * @throws ValidationException
     */
    public function lock(ContributionService $contributionService): void
    {
        $this->validateLock();

        if ($this->field === self::WHOLE_TITLE) {
            $this->password = '';
            $this->dispatch('confirming-whole-title-lock');
            $this->confirmingWholeTitleLock = true;
            return;
        }

        $this->saveLock($contributionService);
    }

    /**
     * Lock the whole entry once the user confirmed it's them.
     *
     * @param ContributionService $contributionService
     *
     * @return void
     * @throws ValidationException
     */
    public function lockWholeTitle(ContributionService $contributionService): void
    {
        $this->resetErrorBag();
        $this->validateLock();
        $this->ensureIdentityIsConfirmed($this->password);

        $this->password = '';
        $this->confirmingWholeTitleLock = false;

        $this->saveLock($contributionService);
    }

    /**
     * The fields that can be locked, with their names.
     *
     * @return array
     */
    #[Computed]
    public function fieldOptions(): array
    {
        $this->entry->loadContributionTranslations();
        $keys = [];

        foreach ($this->entry::contributionFields() as $field) {
            if ($field->location !== ContributionFieldLocation::Translation) {
                $keys[] = $field->key;
                continue;
            }

            foreach ($this->entry->translations->pluck('locale') as $locale) {
                $keys[] = 'translations.' . $locale . '.' . $field->attribute;
            }
        }

        $formatter = ContributionFormatter::forFields($this->entry, array_fill_keys($keys, []));

        return [self::WHOLE_TITLE => __('Whole Title')] + collect($keys)
            ->mapWithKeys(fn (string $key) => [$key => $formatter->fieldLabel($key)])
            ->sort()
            ->all();
    }

    /**
     * Validate the lock.
     *
     * @return void
     * @throws ValidationException
     */
    private function validateLock(): void
    {
        abort_unless(auth()->user()?->can('edit-catalog'), 403);

        Validator::make([
            'field' => $this->field,
            'blocks' => $this->blocks(),
            'reason' => trim($this->reason),
        ], [
            'field' => ['required', Rule::in(array_keys($this->fieldOptions))],
            'blocks' => ['integer', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'blocks.min' => __('Choose what the lock keeps out.'),
        ])->validate();
    }

    /**
     * Save the lock.
     *
     * @param ContributionService $contributionService
     *
     * @return void
     */
    private function saveLock(ContributionService $contributionService): void
    {
        try {
            $contributionService->lock($this->entry, $this->field === self::WHOLE_TITLE ? null : $this->field, $this->blocks(), trim($this->reason), auth()->user());
        } catch (HttpException $exception) {
            $this->addError('form', $exception->getMessage());
            return;
        }

        $this->reset('field', 'reason', 'blocksImporters', 'blocksContributors');
        $this->dispatch('locks-updated');
    }

    /**
     * What the lock keeps out, as lock scope flags.
     *
     * @return int
     */
    private function blocks(): int
    {
        return ($this->blocksImporters ? LockScope::Importers : 0) | ($this->blocksContributors ? LockScope::Contributors : 0);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.edit.lock-form');
    }
}
