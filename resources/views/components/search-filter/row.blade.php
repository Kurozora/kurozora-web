@props(['name', 'filter'])

@php
    $selected = $filter['selected'];
    $anyLabel = __('Any');
@endphp

<div class="flex items-center justify-between gap-3 min-h-11 pl-4 pr-4" data-filter-row>
    <span class="min-w-0 truncate">{{ $filter['title'] }}</span>

    @switch($filter['type'])
        @case('range')
        @case('select')
            <span class="relative flex items-center gap-1 min-w-0 h-11 text-tint">
                <span class="truncate" data-filter-value>{{ $selected === null ? $anyLabel : __($filter['options'][$selected]) }}</span>

                <span class="w-4 shrink-0">
                    @svg('chevron_up_chevron_down', 'fill-current', ['width' => 16])
                </span>

                <select class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" name="{{ $name }}" aria-label="{{ $filter['title'] }}">
                    <option value="">{{ $anyLabel }}</option>
                    @foreach ($filter['options'] as $value => $option)
                        <option value="{{ $value }}" @selected($selected === (string) $value)>{{ __($option) }}</option>
                    @endforeach
                </select>
            </span>
            @break
        @case('date')
            <span class="flex items-center gap-1 h-11 text-tint">
                <span class="relative flex items-center h-full">
                    <span data-filter-value="{{ $anyLabel }}">{{ $selected === null ? $anyLabel : \Carbon\Carbon::createFromFormat('Y-m-d', $selected)->isoFormat('ll') }}</span>

                    <input class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" type="date" name="{{ $name }}" value="{{ $selected }}" aria-label="{{ $filter['title'] }}">
                </span>

                <span class="relative w-4 h-4 shrink-0">
                    <span class="absolute inset-0 {{ $selected === null ? '' : 'invisible' }}" data-filter-chevrons>
                        @svg('chevron_up_chevron_down', 'fill-current', ['width' => 16])
                    </span>

                    <button class="absolute inset-0 cursor-pointer {{ $selected === null ? 'invisible' : '' }}" type="button" aria-label="{{ __('Clear') }}" data-filter-clear>
                        @svg('xmark_circle', 'fill-current', ['width' => 16])
                    </button>
                </span>
            </span>
            @break
        @case('rating')
            <x-star-rating-input name="{{ $name }}" :rating="$selected" />
            @break
        @default
            <input
                class="flex-1 min-w-0 h-11 p-0 bg-transparent border-0 text-right focus:ring-0"
                name="{{ $name }}"
                value="{{ $selected }}"
                aria-label="{{ $filter['title'] }}"
                @if ($filter['type'] === 'double')
                    type="number"
                    step="0.01"
                @elseif ($filter['type'] === 'day')
                    type="number"
                    min="1"
                    max="31"
                @else
                    type="text"
                @endif
            >
    @endswitch
</div>
