@props(['criteria', 'scope' => null, 'form' => null])

@php
    $searchTypes = $scope === null ? $criteria->searchTypes : \App\Enums\SearchType::asWebSelectArray();
    $libraryTypes = $scope === null ? $searchTypes : \App\Enums\SearchType::asWebSelectArray(\App\Enums\SearchScope::Library);
@endphp

<input type="hidden" name="type" value="{{ $criteria->type === $criteria->defaultType ? '' : $criteria->type }}" @if ($form) form="{{ $form }}" @endif>

<div class="flex gap-2 pt-4 pb-4 pl-4 pr-4 whitespace-nowrap overflow-x-scroll no-scrollbar safe-area-inset-bleed">
    @foreach ($searchTypes as $key => $value)
        @php
            $slug = str($value)->slug()->value();
            $slug = $slug === 'all' ? '' : $slug;
            $isCatalogOnly = !isset($libraryTypes[$key]);
        @endphp

        <x-toggle-button :selected="$criteria->type === $slug" :hidden="$isCatalogOnly && $scope === \App\Enums\SearchScope::Library" :data-search-catalog-only="$isCatalogOnly" value="{{ $slug === $criteria->defaultType ? '' : $slug }}" :form="$form" data-search-choice="type">{{ __($value) }}</x-toggle-button>
    @endforeach
</div>
