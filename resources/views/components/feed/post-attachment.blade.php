@props(['warning' => null])

@if ($warning === null)
    {{ $slot }}
@else
    <div class="relative w-full pointer-events-auto">
        {{ $slot }}

        <x-feed.post-cover :warning="$warning" />
    </div>
@endif
