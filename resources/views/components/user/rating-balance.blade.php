@props(['user', 'counts', 'selected' => null, 'form' => 'search-bar'])

@php
    $comparisons = \App\Enums\RatingComparison::getInstances();
@endphp

<div {{ $attributes->merge(['class' => 'ml-4 mr-4 p-4 bg-secondary rounded-2xl']) }}>
    <div class="flex rounded-full overflow-hidden" style="gap: 2px; height: 12px; background-color: color-mix(in srgb, var(--primary-text-color) 15%, transparent);" aria-hidden="true">
        @foreach ($comparisons as $comparison)
            @continue($counts[$comparison->value] === 0)

            <span style="flex: {{ $counts[$comparison->value] }}; min-width: 6px; background-color: {{ $comparison->color() }};{{ $selected && $selected->isNot($comparison) ? ' opacity: 0.3;' : '' }}"></span>
        @endforeach
    </div>

    <div class="flex gap-2 mt-3">
        @foreach ($comparisons as $comparison)
            @php
                $isSelected = $selected?->is($comparison) ?? false;
            @endphp

            <button
                class="flex flex-col flex-1 min-w-0 pt-2 pb-2 pl-2 pr-2 text-left rounded-xl {{ $isSelected ? 'bg-tertiary' : 'hover:bg-tertiary' }}"
                type="button"
                form="{{ $form }}"
                value="{{ $isSelected ? '' : $comparison->slug() }}"
                aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                data-search-choice="compare"
            >
                <span class="flex gap-1.5 items-center text-xl font-bold">
                    <span class="shrink-0 rounded-full" style="width: 10px; height: 10px; background-color: {{ $comparison->color() }};" aria-hidden="true"></span>
                    {{ number_format($counts[$comparison->value]) }}
                </span>
                <span class="max-w-full text-sm text-secondary break-words">{{ $comparison->title($user) }}</span>
            </button>
        @endforeach
    </div>
</div>
