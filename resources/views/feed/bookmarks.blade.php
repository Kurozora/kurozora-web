<x-base-layout>
    <x-slot:title>
        {{ __('Bookmarks') }}
    </x-slot:title>

    <x-slot:meta>
        <meta name="robots" content="noindex">
    </x-slot:meta>

    <x-slot:styles>
        @vite(['resources/css/watch.css'])
    </x-slot:styles>

    <x-slot:scripts>
        @vite(['resources/js/gif.js', 'resources/js/markdown.js', 'resources/js/emoji.js', 'resources/js/watch.js'])
    </x-slot:scripts>

    <main>
        <x-back-link :url="route('feed.index')" :label="__('Feed')" :title="__('Bookmarks')" :keeps-scroll="true">
            <p class="text-secondary">{{ __('Only you can see your bookmarks.') }}</p>
        </x-back-link>

        <div class="pb-6 xl:safe-area-inset">
            <section class="mt-4 border-t border-primary">
                <livewire:components.feed-messages :bookmarked="true" />
            </section>
        </div>

        <x-feed.message-modals />
    </main>
</x-base-layout>
