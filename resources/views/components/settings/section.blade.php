@props(['title' => null])

<section {{ $attributes->merge(['class' => 'flex flex-col gap-2']) }}>
    @if ($title)
        <h3 class="pl-4 pr-4 text-xs font-semibold text-secondary">{{ $title }}</h3>
    @endif

    <div class="flex flex-col bg-secondary rounded-xl overflow-hidden">
        {{ $slot }}
    </div>
</section>
