<x-base-layout>
    <x-slot:title>
        {{ $title }}
    </x-slot:title>

    <x-slot:description>
        {{ $title }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ $title }}" />
        <meta property="og:description" content="{{ $title }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ route('feed.tags', $hashtag) }}">
    </x-slot:meta>

    <x-slot:styles>
        @vite(['resources/css/watch.css'])
    </x-slot:styles>

    <x-slot:scripts>
        @vite(['resources/js/gif.js', 'resources/js/markdown.js', 'resources/js/emoji.js', 'resources/js/watch.js'])
    </x-slot:scripts>

    <main>
        <x-back-link :url="route('feed.index')" :label="__('Feed')" :title="'#' . $hashtag->name" :keeps-scroll="true">
            <p class="text-secondary">{{ trans_choice('{1} :x post|[2,*] :x posts', $hashtag->usage_count, ['x' => $hashtag->usage_count]) }}</p>
        </x-back-link>

        <div class="pb-6 xl:safe-area-inset">
            @if ($hashtag->usage_count > 0)
                <section class="mt-4 border-t border-primary">
                    <livewire:components.feed-messages :hashtag="$hashtag" />
                </section>
            @else
                <x-empty-state :inset="false" icon="number" :heading="__('No Posts')" :description="__('Nothing has been tagged with this hashtag yet.')" />
            @endif
        </div>

        <x-feed.message-modals />
    </main>
</x-base-layout>
