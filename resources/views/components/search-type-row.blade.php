@props(['criteria', 'scope'])

@php
    $libraryTypes = \App\Enums\SearchType::asWebSelectArray(\App\Enums\SearchScope::Library);
@endphp

<input type="hidden" name="type" value="{{ $criteria->type === $criteria->defaultType ? '' : $criteria->type }}">

<div class="flex gap-2 pt-1 pb-1 whitespace-nowrap overflow-x-scroll no-scrollbar">
    @foreach (\App\Enums\SearchType::asWebSelectArray() as $key => $value)
        @php
            $slug = str($value)->slug()->value();
            $isCatalogOnly = !isset($libraryTypes[$key]);
        @endphp

        <x-toggle-button :selected="$criteria->type === $slug" :hidden="$isCatalogOnly && $scope === \App\Enums\SearchScope::Library" :data-search-catalog-only="$isCatalogOnly" value="{{ $slug === $criteria->defaultType ? '' : $slug }}" data-search-choice="type">{{ __($value) }}</x-toggle-button>
    @endforeach
</div>
