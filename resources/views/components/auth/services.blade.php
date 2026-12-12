<section {{ $attributes->merge(['class' => 'flex flex-col items-center space-y-4 mt-16 text-center']) }}>
    <div class="flex justify-center gap-3" aria-hidden="true">
        @foreach (['notifications', 'lock', 'theme', 'message', 'privacy', 'rectangle.stack.fill'] as $icon)
            <x-settings.icon :image="$icon" size="min(52px, calc((100vw - 92px) / 6))" />
        @endforeach
    </div>

    <p class="text-sm">{{ __('Your :x Account lets you access your library, favorites, reminders, reviews, and more on your devices, automatically.', ['x' => config('app.name')]) }}</p>
</section>
