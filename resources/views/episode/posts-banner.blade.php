<x-notification-banner
    :title="__('See what people said')"
    :description="\App\Support\SpoilerSubjects::label($episode)"
    :href="route('episodes.posts', $episode)"
    :link-label="__('See what people said')"
>
    <x-slot:icon>
        <span class="shrink-0 text-tint" aria-hidden="true">
            @svg('bubble_left_and_bubble_right_fill', 'fill-current', ['width' => 28])
        </span>
    </x-slot:icon>

    <button
        class="relative z-10 mt-2 text-sm text-secondary hover:text-primary"
        type="button"
        data-notification-banner-mute="episode-posts-prompt"
    >{{ __('Don’t Ask Again') }}</button>
</x-notification-banner>
