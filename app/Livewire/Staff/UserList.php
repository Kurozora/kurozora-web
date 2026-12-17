<?php

namespace App\Livewire\Staff;

use App\Enums\MediaCollection;
use App\Enums\UserRole;
use App\Models\User;
use App\Support\EntryPresentation;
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
     * The search by name, or by email for admins.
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
     * Whether the person can see email addresses.
     *
     * @return bool
     */
    #[Computed]
    public function canSeeEmail(): bool
    {
        return auth()->user()?->can('administer') ?? false;
    }

    /**
     * The accounts matching the filters, newest first.
     *
     * @return Paginator
     */
    #[Computed]
    public function users(): Paginator
    {
        $search = ltrim(trim($this->search), '@');
        $like = '%' . addcslashes($search, '%_\\') . '%';

        return User::query()
            ->with(EntryPresentation::withImages(MediaCollection::Profile))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($like) {
                $query->where('username', 'like', $like)
                    ->orWhere('slug', 'like', $like);

                if ($this->canSeeEmail) {
                    $query->orWhere('email', 'like', $like);
                }
            }))
            ->when($this->isUnconfirmedOnly && $this->canSeeEmail, fn ($query) => $query->whereNull('email_verified_at'))
            ->orderByDesc('id')
            ->simplePaginate(self::PER_PAGE);
    }

    /**
     * The names of the columns.
     *
     * @return array
     */
    #[Computed]
    public function columns(): array
    {
        return [
            'roles' => __('Roles'),
            'pro' => __('Pro'),
            'plus' => __('Kurozora+'),
            ...($this->canSeeEmail ? ['confirmed' => __('Confirmed')] : []),
            'joined' => __('Joined'),
        ];
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.user-list', [
            'rows' => collect($this->users->items())->map(fn (User $user) => [
                'key' => $user->id,
                'url' => route('staff.users.show', $user),
                'label' => (string) $user->username,
                'detail' => $this->canSeeEmail ? '@' . $user->slug . ' · ' . $user->email : '@' . $user->slug,
                'image' => $user->getFirstMediaUrl(MediaCollection::Profile) ?: asset('images/placeholders/user_profile.webp'),
                'imageShape' => 'circle',
                'cells' => [
                    'roles' => collect($user->role_flags?->getFlags() ?? [])
                        ->reject(fn (UserRole $role) => $role->value === UserRole::None)
                        ->map(fn (UserRole $role) => $role->description)
                        ->join(', '),
                    'pro' => (bool) $user->is_pro,
                    'plus' => (bool) $user->is_subscribed,
                    'confirmed' => $user->email_verified_at !== null,
                    'joined' => (string) $user->created_at?->isoFormat('ll'),
                ],
            ])->all(),
        ]);
    }
}
