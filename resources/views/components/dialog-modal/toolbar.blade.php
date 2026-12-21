<footer {{ $attributes->merge(['class' => 'sticky bottom-0 z-10 pt-8 pb-4']) }}>
    <x-edge-blur edge="bottom" height="100%" plateau="calc(100% - 2rem)" />

    <div class="relative pl-4 pr-4 text-right">
        {{ $slot }}
    </div>

    <div class="sm:hidden" style="height: env(safe-area-inset-bottom, 0px);"></div>
</footer>
