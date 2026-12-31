@props(['library'])

@php
    $statusOptions = $library->statusOptions();
    $numberOptions = $library->numberOptions();
    $stats = $library->stats();
    $shape = $library->kind === \App\Enums\UserLibraryKind::Game ? 'square' : 'poster';
@endphp

<div class="rounded-xl bg-secondary overflow-hidden">
    <x-share-card.menu-row
        :label="__('Show')"
        :value="$library->status === null ? __('Whole Library') : $statusOptions[$library->status]"
        :options="$statusOptions"
        :selected="$library->status"
        data-library-control="status"
    >
        <option value="">{{ __('Whole Library') }}</option>
    </x-share-card.menu-row>
</div>

<div class="flex flex-col gap-2">
    <div class="flex items-center justify-between pl-1 pr-1 text-sm font-semibold">
        <h3 class="text-secondary">{{ __('Titles') }}</h3>
        <button class="text-tint" type="button" data-library-action="choose">{{ __('Choose') }}</button>
    </div>

    <div class="flex flex-wrap gap-2 pt-3 pb-3 pl-3 pr-3 rounded-xl bg-secondary" role="list" aria-label="{{ __('Titles') }}" data-library-places="{{ $shape }}">
        @for ($place = 0; $place < \App\Support\LibraryCard::MAXIMUM_TITLES; $place++)
            @php($title = $library->titles[$place] ?? null)

            @if ($title === null)
                <div role="listitem" data-library-place>
                    <div data-library-empty></div>
                </div>
            @else
                <div role="listitem" tabindex="0" title="{{ $title->title }}" aria-label="{{ ($place + 1) . '. ' . $title->title }}" data-library-place data-library-pick="{{ $title->slug }}">
                    <x-share-card.library-artwork :title="$title" />
                    <span data-library-badge="{{ $place < \App\Support\LibraryCard::LEADING_TITLES ? 'leading' : '' }}" aria-hidden="true">{{ $place + 1 }}</span>
                </div>
            @endif
        @endfor
    </div>

    <p class="pl-1 pr-1 text-xs text-secondary">{{ __('Matte and Foil show the first three. Full Art shows all eight.') }}</p>
</div>

<div class="flex flex-col gap-2">
    <h3 class="pl-1 pr-1 text-sm font-semibold text-secondary">{{ __('Numbers') }}</h3>

    <div class="rounded-xl bg-secondary overflow-hidden">
        @foreach (array_keys($library->values) as $place => $number)
            <div class="{{ $loop->first ? '' : 'border-t border-primary' }}">
                <x-share-card.menu-row
                    :label="$stats[$place]['label']"
                    :value="$stats[$place]['value']"
                    :options="$numberOptions"
                    :selected="$number"
                    data-library-control="number"
                    data-library-number="{{ $place }}"
                />
            </div>
        @endforeach
    </div>
</div>

<div class="rounded-xl bg-secondary overflow-hidden">
    <button class="w-full h-11 pl-4 pr-4 text-left text-tint" type="button" data-library-action="reset">{{ __('Reset Card') }}</button>
</div>
