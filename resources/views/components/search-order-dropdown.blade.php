@props(['criteria', 'hasLetters' => true, 'hasPages' => true, 'hasDefaultOrder' => false])

@php
    $isActive = $criteria->isOrdering() || ($hasLetters && $criteria->letter !== '');
    $letters = collect([__('All') => ''])->merge($criteria->letteredIndex());
@endphp

@foreach ($criteria->order as $key => $order)
    <input type="hidden" name="order[{{ $key }}]" value="{{ $hasDefaultOrder ? '' : $order['selected'] }}">
@endforeach

@if ($hasLetters)
    <input type="hidden" name="letter" value="{{ $criteria->letter }}">
@endif

@if ($hasPages)
    <input type="hidden" name="perPage" value="{{ $criteria->perPage === 25 ? '' : $criteria->perPage }}">
@endif

<x-dropdown id="order-options" width="48" :overflow="false" :auto-placement="true">
    <x-slot:trigger>
        <x-square-button title="{{ __('Order') }}" aria-label="{{ __('Order') }}" aria-haspopup="menu" data-search-order-trigger>
            @svg($isActive ? 'arrow_up_arrow_down_circle_fill' : 'arrow_up_arrow_down_circle', 'fill-current', ['width' => '28'])
        </x-square-button>
    </x-slot:trigger>

    <x-slot:content>
        <div class="p-1" role="menu" aria-label="{{ __('Order') }}">
            @if (!empty($criteria->order))
                @foreach ($criteria->order as $key => $order)
                    @php
                        $selectedOption = $order['selected'] === null ? false : array_search($order['selected'], $order['options'], true);
                    @endphp

                    <x-menu.submenu :label="$order['title']" :subtitle="$selectedOption === false ? '' : __($selectedOption)" is-menu>
                        @foreach ($order['options'] as $optionTitle => $direction)
                            @continue($direction === null)

                            <x-menu.choice name="order[{{ $key }}]" :value="$direction" :selected="$order['selected'] === $direction">{{ __($optionTitle) }}</x-menu.choice>
                        @endforeach
                    </x-menu.submenu>
                @endforeach

                <x-hr class="my-1" />
            @endif

            @if ($hasLetters)
                <x-menu.submenu :label="__('Letter')" :subtitle="$letters->search($criteria->letter)" is-menu>
                    <div class="flex flex-wrap" style="width: 11.375rem;" role="none">
                        @foreach ($letters as $label => $letter)
                            <x-menu.item class="font-semibold {{ $criteria->letter === $letter ? 'text-tint' : '' }}" style="width: 25%; text-align: center;" role="menuitemradio" aria-checked="{{ $criteria->letter === $letter ? 'true' : 'false' }}" value="{{ $letter }}" data-search-choice="letter">{{ $label }}</x-menu.item>
                        @endforeach
                    </div>
                </x-menu.submenu>
            @endif

            @if ($hasPages)
                <x-menu.submenu :label="__('Per Page')" :subtitle="(string) $criteria->perPage" is-menu>
                    @foreach ([25, 50, 100] as $amount)
                        <x-menu.choice name="perPage" :value="$amount === 25 ? '' : $amount" :selected="$criteria->perPage === $amount">{{ $amount }}</x-menu.choice>
                    @endforeach
                </x-menu.submenu>
            @endif

            <div role="none" data-search-ordering @if (!$criteria->isOrdering()) hidden @endif>
                <x-hr class="my-1" />

                <x-menu.item class="text-red-500" role="menuitem" icon="xmark_circle_fill" data-search-reset="order">{{ __('Stop sorting') }}</x-menu.item>
            </div>
        </div>
    </x-slot:content>
</x-dropdown>
