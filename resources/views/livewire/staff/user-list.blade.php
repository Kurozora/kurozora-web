<div class="flex flex-col gap-4 pl-4 pr-4 xl:safe-area-inset">
    <div class="flex flex-wrap items-center gap-4">
        <x-input class="flex-1 min-w-48" type="search" autocomplete="off" placeholder="{{ auth()->user()->can('administer') ? __('Search by username or email') : __('Search by username') }}" aria-label="{{ __('Search') }}" wire:model.live.debounce.300ms="search" />

        @can('administer')
            <x-checkbox wire:model.live="isUnconfirmedOnly">{{ __('Unconfirmed email only') }}</x-checkbox>
        @endcan
    </div>

    <div class="flex flex-col bg-secondary rounded-xl overflow-hidden">
        @if ($this->users === null)
            <p class="pt-3 pb-3 pl-4 pr-4 text-sm text-secondary">{{ __('Search for an account.') }}</p>
        @else
            @forelse ($this->users as $listedUser)
                @if (!$loop->first)
                    <x-settings.separator />
                @endif

                <a class="flex items-center gap-3 min-h-11 pt-2 pb-2 pl-4 pr-4 hover:bg-tertiary" href="{{ route('staff.users.show', $listedUser) }}" wire:key="staff-user-{{ $listedUser->id }}" wire:navigate>
                    <span class="flex-1 min-w-0 break-words">{{ $listedUser->username }}</span>

                    @if ($listedUser->email_verified_at === null)
                        <span class="shrink-0 text-sm text-secondary">{{ __('Unconfirmed') }}</span>
                    @endif

                    <time class="shrink-0 text-sm text-secondary" datetime="{{ $listedUser->created_at?->toIso8601String() }}">{{ $listedUser->created_at?->isoFormat('ll') }}</time>
                </a>
            @empty
                <p class="pt-3 pb-3 pl-4 pr-4 text-sm text-secondary">{{ __('No accounts match.') }}</p>
            @endforelse
        @endif
    </div>

    @if ($this->users !== null)
        {{ $this->users->links() }}
    @endif
</div>
