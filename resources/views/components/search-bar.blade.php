@props(['criteria', 'action', 'id' => 'search-bar', 'hidden' => [], 'placeholder' => __('I’m searching for…'), 'hasLetters' => true, 'hasPages' => true, 'scope' => null, 'variant' => 'page'])

@php
    $isIdle = $scope !== null && $criteria->search === '';
    $isInHeader = $variant === 'header';
    $rowClasses = match ($variant) {
        'header' => 'flex gap-2 items-center',
        default => 'gap-2 items-center mt-4 mb-4 pl-4 pr-4 space-y-2 sm:flex sm:space-y-0',
    };
@endphp

<form id="{{ $id }}" method="get" action="{{ $action }}" data-search-bar @if ($isIdle) data-search-idle @endif>
    @foreach ($hidden as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach

    <div class="{{ $rowClasses }}">
        <div class="flex flex-1 gap-2 items-center" data-search-bar-field>
            <x-input class="w-full" type="search" name="q" value="{{ $criteria->search }}" placeholder="{{ $placeholder }}" />

            <x-search-hint-button />
        </div>

        <div class="flex flex-1 items-center justify-end space-x-1" style="min-height: 2.75rem;" data-search-bar-actions>
            <x-spinner :wire-loading-enabled="false" hidden data-loading />

            @if (!$isIdle)
                {{-- Order --}}
                <x-search-order-dropdown :criteria="$criteria" :has-letters="$hasLetters" :has-pages="$hasPages" />

                {{-- Filter --}}
                @if (!empty($criteria->filter))
                    <x-search-filter-sheet :criteria="$criteria" />
                @endif
            @endif

            @if (!empty($rightBarButtonItems))
                {{ $rightBarButtonItems }}
            @endif
        </div>
    </div>

    @unless ($isInHeader)
        <x-hr class="mt-4 ml-4 mr-4" />

        @if (!empty($criteria->searchTypes))
            <x-search-type-row :criteria="$criteria" :scope="$scope" />
        @endif
    @endunless
</form>
