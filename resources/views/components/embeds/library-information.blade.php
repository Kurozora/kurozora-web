@props(['information' => '', 'userRating' => null, 'stacked' => false])

@if (!empty($information) || $userRating !== null)
    <div {{ $attributes->merge(['class' => ($stacked ? 'flex flex-col items-start gap-1' : 'flex items-center justify-between gap-2') . ' text-xs leading-tight']) }}>
        @if (!empty($information))
            <span class="max-w-full truncate">{{ $information }}</span>
        @endif

        @if ($userRating !== null)
            <span class="inline-flex items-center gap-0.5 shrink-0 font-bold text-tint">
                @svg('star_fill', 'fill-current', ['width' => 10])
                {{ number_format((float) $userRating, 1) }}
            </span>
        @endif
    </div>
@endif
