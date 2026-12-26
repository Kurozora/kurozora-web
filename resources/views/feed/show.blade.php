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
        <link rel="canonical" href="{{ route('feed.details', $feedMessage) }}">
    </x-slot:meta>

    <x-slot:styles>
        @vite(['resources/css/watch.css'])
    </x-slot:styles>

    <x-slot:scripts>
        @vite(['resources/js/gif.js', 'resources/js/markdown.js', 'resources/js/emoji.js', 'resources/js/watch.js'])
    </x-slot:scripts>

    <main>
        <x-page-header :title="__('Post')">
            <x-slot:navigation>
                <a href="{{ route('feed.index') }}" class="text-secondary text-sm hover:underline" onclick="event.preventDefault(); historyManager.back('{{ route('feed.index') }}')">
                    ← {{ __('Feed') }}
                </a>
            </x-slot:navigation>

            <p class="text-secondary">{{ trans_choice('{1} :x reply|[2,*] :x replies', $feedMessage->replies_count, ['x' => $feedMessage->replies_count]) }}</p>
        </x-page-header>

        <div class="pb-6 xl:safe-area-inset">
            <section class="mb-4">
                <x-feed.message-lockup :feed-message="$feedMessage" :is-detail-page="true" />
            </section>

            <section class="pb-4 pl-4 pr-4">
                <livewire:components.feed-message-composer :parent-message="$feedMessage" />
            </section>

            @if ($feedMessage->replies_count)
                <section class="border-t border-primary">
                    <livewire:components.feed-messages :parent-message="$feedMessage" />
                </section>
            @else
                <div class="border-t border-primary">
                    <x-empty-state icon="bubble_left_and_bubble_right_fill" :heading="__('No Replies')" :description="__('Be the first to reply to this message!')" />
                </div>
            @endif
        </div>

        <x-feed.message-modals />
    </main>
</x-base-layout>
