<div {{ $attributes->merge(['class' => 'flex items-center gap-1 text-xs font-semibold text-secondary']) }}>
    @svg('lock_fill', 'fill-current shrink-0', ['width' => 12, 'aria-hidden' => 'true'])
    <span class="grow">{{ __('Premium') }}</span>
    <button type="button" class="text-tint" x-on:click="$dispatch('get-premium-glyphs')">{{ __('Get :x+', ['x' => config('app.name')]) }}</button>
</div>
