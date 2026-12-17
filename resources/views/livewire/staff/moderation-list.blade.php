<div class="flex flex-col gap-4 pl-4 pr-4 xl:safe-area-inset">
    <x-input type="search" autocomplete="off" placeholder="{{ __('Search the text') }}" aria-label="{{ __('Search the text') }}" wire:model.live.debounce.300ms="search" />

    <div class="flex flex-col gap-3">
        @forelse ($this->items as $item)
            <article class="flex flex-col gap-2 pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl" wire:key="moderation-{{ $kind }}-{{ $item->getKey() }}">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                    @if ($item->user !== null)
                        <a class="font-semibold text-tint hover:underline" href="{{ route('staff.users.show', $item->user) }}" wire:navigate>{{ $item->user->username }}</a>
                    @else
                        <span class="font-semibold">{{ __('A removed account') }}</span>
                    @endif

                    <time class="text-secondary" datetime="{{ $item->created_at?->toIso8601String() }}">{{ $item->created_at?->diffForHumans() }}</time>

                    <button type="button" class="ml-auto text-red-500 cursor-pointer hover:underline" wire:click="delete({{ $item->getKey() }})">{{ __('Delete') }}</button>
                </div>

                <p class="text-sm whitespace-pre-line break-words">{{ $textOf($item) }}</p>
            </article>
        @empty
            <p class="pt-3 pb-3 pl-4 pr-4 bg-secondary text-sm text-secondary rounded-xl">{{ trim($search) === '' ? __('Nothing here yet.') : __('Nothing matches the search.') }}</p>
        @endforelse
    </div>

    {{ $this->items->links() }}
</div>
