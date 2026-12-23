<p {{ $attributes->merge(['class' => 'text-xs text-secondary']) }}>
    <span class="block">{{ __('Built with lack of 😴, lots of 🍵 and 🌸 allergy by Kirito') }}</span>
    <span class="block">{{ __(':x :y', ['x' => config('app.name'), 'y' => config('app.version')]) }}</span>
</p>
