@props(['key', 'entries', 'names', 'matches', 'placeholder', 'newName' => null])

<div class="relative flex flex-wrap items-center gap-1.5">
    @foreach ($entries as $index => $entry)
        <span class="inline-flex items-center gap-1 pt-1 pb-1 pl-2.5 pr-1.5 bg-tertiary text-sm rounded-md" wire:key="{{ $key }}-{{ md5(json_encode($entry)) }}">
            {{ $names[$entry] ?? $entry }}

            <button type="button" class="text-secondary cursor-pointer hover:text-primary" wire:click="removeListEntry('{{ $key }}', {{ $index }})" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}">
                @svg('xmark', 'fill-current', ['width' => 9])
            </button>
        </span>
    @endforeach

    <div class="group/search sm:relative">
        <x-edit.input
            id="edit-{{ $key }}"
            width="w-40"
            align="left"
            class="pl-1 text-sm"
            autocomplete="off"
            placeholder="{{ $placeholder }}"
            wire:model.live.debounce.250ms="searches.{{ $key }}"
            wire:keydown.enter.prevent="addFirstMatch('{{ $key }}')"
        />

        @if (!empty($matches) || $newName !== null)
            <div class="hidden absolute left-0 right-0 z-20 mt-2 pt-2 pb-2 pl-2 pr-2 bg-secondary border border-primary rounded-xl shadow-lg focus:outline-none group-focus-within/search:block sm:right-auto sm:w-64" tabindex="-1">
                @foreach ($matches as $matchKey => $matchName)
                    <button type="button" class="block w-full pt-1.5 pb-1.5 pl-2 pr-2 text-sm text-left rounded-md cursor-pointer hover:bg-tertiary" wire:key="{{ $key }}-match-{{ $matchKey }}" wire:click="addListEntry('{{ $key }}', {{ $matchKey }})">{{ $matchName }}</button>
                @endforeach

                @if ($newName !== null)
                    <button type="button" class="block w-full pt-1.5 pb-1.5 pl-2 pr-2 text-sm text-left text-tint rounded-md cursor-pointer hover:bg-tertiary" wire:click="addTypedTag">{{ __('Create “:x”', ['x' => $newName]) }}</button>
                @endif
            </div>
        @endif
    </div>
</div>
