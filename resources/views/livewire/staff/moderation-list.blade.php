<div class="xl:safe-area-inset">
    <div class="flex flex-col gap-4 pl-4 pr-4">
        <x-search-field model="search" :placeholder="__('Search the text')" />

        @forelse ($cards as $card)
            <x-staff.moderated-card :card="$card" :text-save-arguments="[$card['id']]" wire:key="moderated-{{ $kind }}-{{ $card['id'] }}">
                <x-slot:toggles>
                    @foreach ($this->flags as $flag => $flagName)
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 pt-1 pb-1 pl-2.5 pr-3 bg-tertiary rounded-full cursor-pointer hover:opacity-90"
                            aria-pressed="{{ $card['flags'][$flag] ? 'true' : 'false' }}"
                            wire:click="toggleFlag({{ $card['id'] }}, '{{ $flag }}')"
                            wire:loading.attr="disabled"
                        >
                            <span class="flex items-center justify-center w-3 h-3 text-tint">
                                @if ($card['flags'][$flag])
                                    @svg('checkmark', 'fill-current', ['width' => 11])
                                @endif
                            </span>

                            {{ $flagName }}
                        </button>
                    @endforeach
                </x-slot:toggles>

                <x-slot:actions>
                    @if ($card['url'] !== null)
                        <a class="text-tint hover:underline" href="{{ $card['url'] }}" wire:navigate>{{ __('View') }}</a>
                    @endif

                    @if ($card['user'] !== null)
                        <a class="text-tint no-external-icon hover:underline" href="{{ route('staff.users.show', $card['user']) }}#timeout" wire:navigate>{{ __('Time Out') }}</a>
                    @endif

                    <span class="inline-flex justify-end w-28" x-data="{ isConfirming: false }">
                        <button type="button" class="text-red-500 cursor-pointer hover:underline" x-show="!isConfirming" x-on:click="isConfirming = true">{{ __('Delete') }}</button>
                        <button type="button" class="text-red-500 cursor-pointer hover:underline" x-show="isConfirming" x-cloak wire:click="delete({{ $card['id'] }})">{{ __('Delete for Good') }}</button>
                    </span>
                </x-slot:actions>
            </x-staff.moderated-card>
        @empty
            <p class="pt-3 pb-3 pl-4 pr-4 bg-secondary text-sm text-secondary rounded-xl">{{ trim($search) === '' ? __('Nothing here.') : __('Nothing matches the search.') }}</p>
        @endforelse

        {{ $this->items->links() }}
    </div>
</div>
