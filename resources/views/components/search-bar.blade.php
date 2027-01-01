@props(['criteria', 'action', 'id' => 'search-bar', 'hidden' => [], 'placeholder' => __('I’m searching for…'), 'hasField' => true, 'hasLetters' => true, 'hasPages' => true, 'hasDefaultOrder' => false, 'scope' => null])

@php
    $isIdle = $scope !== null && $criteria->search === '';
    $chips = $isIdle ? [] : $criteria->chips();
@endphp

<form id="{{ $id }}" class="pt-2" method="get" action="{{ $action }}" data-search-bar @if ($isIdle) data-search-idle @endif @if ($criteria->isFiltering()) data-needs-connection @endif>
    @foreach ($hidden as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach

    <div class="flex flex-wrap gap-x-2 gap-y-1 items-center">
        @if ($hasField)
            <div class="flex gap-2 items-center w-full min-w-0 sm:flex-1" style="min-height: 2.75rem;" data-search-bar-field>
                <div class="relative flex-1 min-w-0">
                    <x-input class="w-full" style="padding-right: 2.5rem;" type="search" name="q" value="{{ $criteria->search }}" placeholder="{{ $placeholder }}" />

                    <div class="absolute inline-flex items-center top-0 right-0 pr-3 h-full pointer-events-none">
                        <x-spinner :wire-loading-enabled="false" hidden data-loading />
                    </div>
                </div>

                <x-search-hint-button />
            </div>
        @endif

        <div class="flex gap-2 items-center w-full min-w-0 sm:flex-1" data-search-bar-tools>
            <div class="flex flex-1 gap-2 min-w-0 overflow-x-scroll no-scrollbar" data-search-chips @if ($chips === []) data-is-empty @endif>
                @foreach ($chips as $chip)
                    <x-search-filter.chip :chip="$chip" />
                @endforeach
            </div>

            <div class="flex shrink-0 items-center space-x-1" style="min-height: 2.75rem;" data-search-bar-actions>
                @if (!$isIdle)
                    {{-- Order --}}
                    <div data-search-order>
                        <x-search-order-dropdown :criteria="$criteria" :has-letters="$hasLetters" :has-pages="$hasPages" :has-default-order="$hasDefaultOrder" />
                    </div>

                    {{-- Filter --}}
                    @if (!empty($criteria->filter))
                        <x-search-filter-sheet :criteria="$criteria" />
                    @endif
                @endif

                {{ $rightBarButtonItems ?? '' }}
            </div>
        </div>

        @if (!empty($criteria->searchTypes))
            <div class="w-full min-w-0">
                <x-search-type-row :criteria="$criteria" :scope="$scope" />
            </div>
        @endif
    </div>
</form>
