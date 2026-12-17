<?php

namespace App\Livewire\Staff;

use App\Models\User;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class UserList extends Component
{
    use WithPagination;

    /**
     * The most accounts a page lists.
     *
     * @var int
     */
    const int PER_PAGE = 50;

    /**
     * The search by username, or by email for admins.
     *
     * @var string $search
     */
    public string $search = '';

    /**
     * Whether the list shows only the accounts that never confirmed their email.
     *
     * @var bool $isUnconfirmedOnly
     */
    public bool $isUnconfirmedOnly = false;

    /**
     * Prepare the component.
     *
     * @return void
     */
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('use-staff-tools'), 403);
    }

    /**
     * Start from the first page when the filters change.
     *
     * @return void
     */
    public function updated(): void
    {
        $this->resetPage();
    }

    /**
     * The accounts matching the filters, newest first.
     *
     * @return Paginator|null
     */
    #[Computed]
    public function users(): ?Paginator
    {
        $search = trim($this->search);
        $canSeePrivate = auth()->user()?->can('administer') ?? false;
        $isUnconfirmedOnly = $this->isUnconfirmedOnly && $canSeePrivate;

        if (mb_strlen($search) < 2 && !$isUnconfirmedOnly) {
            return null;
        }

        $like = '%' . addcslashes($search, '%_\\') . '%';

        return User::query()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($like, $canSeePrivate) {
                $query->where('username', 'like', $like);

                if ($canSeePrivate) {
                    $query->orWhere('email', 'like', $like);
                }
            }))
            ->when($isUnconfirmedOnly, fn ($query) => $query->whereNull('email_verified_at'))
            ->orderByDesc('id')
            ->simplePaginate(self::PER_PAGE, ['id', 'username', 'slug', 'email_verified_at', 'created_at']);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.user-list');
    }
}
