@props(['counts'])

@php
    $sourceNames = ['web' => __('Website'), 'api' => __('Apps')];
    $kindNames = ['signed_in' => __('Signed In'), 'guests' => __('Guests')];
    $total = collect($counts)->flatten()->sum();
    $statuses = [
        'connecting' => ['bg-[#fab219]', __('Connecting…')],
        'live' => ['bg-[#0ca30c]', __('Live')],
        'failed' => ['bg-[#d03b3b]', __('Disconnected')],
    ];
@endphp

<section {{ $attributes->merge(['class' => 'flex flex-col gap-4 pt-3 pb-4 pl-4 pr-4 bg-secondary rounded-xl']) }} data-online-now data-online-endpoint="/stats/online" data-updated-template="{{ __('Updated :x') }}">
    <header class="flex items-center justify-between gap-3 text-xs text-secondary">
        @foreach ($statuses as $status => [$dotClass, $statusName])
            <span class="flex items-center gap-2" data-online-status="{{ $status }}" @if ($status !== 'connecting') hidden @endif>
                <span class="w-2 h-2 rounded-full {{ $dotClass }}"></span>
                {{ $statusName }}
            </span>
        @endforeach

        <time datetime="{{ now()->toIso8601String() }}" data-online-updated>{{ __('Updated :x', ['x' => __('now')]) }}</time>
    </header>

    <div class="flex flex-col">
        <p class="text-5xl font-light tabular-nums" data-online-count="total">{{ number_format($total) }}</p>
        <p class="mt-1 text-sm text-secondary">{{ __('Active Visitors') }}</p>
    </div>

    <div class="flex flex-wrap gap-x-8 gap-y-4">
        @foreach ($sourceNames as $source => $sourceName)
            <div class="flex flex-col flex-1 min-w-56">
                <h3 class="mb-1 text-xs font-semibold text-secondary">{{ $sourceName }}</h3>

                @foreach ($kindNames as $kind => $kindName)
                    <div class="flex items-center justify-between gap-3 min-h-10 [&+&]:border-t [&+&]:border-primary">
                        <span>{{ $kindName }}</span>
                        <span class="font-semibold tabular-nums" data-online-count="{{ $source }}.{{ $kind }}">{{ number_format($counts[$source][$kind]) }}</span>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</section>
