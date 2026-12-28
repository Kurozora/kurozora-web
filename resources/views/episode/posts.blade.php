@php($title = __('Posts About :x', ['x' => $subject['label']]))

<x-base-layout>
    <x-slot:title>
        {{ $title }}
    </x-slot:title>

    <x-slot:description>
        {{ __('See what people on :x said about :y.', ['x' => config('app.name'), 'y' => $subject['label']]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ $title }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('See what people on :x said about :y.', ['x' => config('app.name'), 'y' => $subject['label']]) }}" />
        <meta property="og:image" content="{{ $subject['imageURL'] }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ route('episodes.posts', $episode) }}">
    </x-slot:meta>

    <x-slot:styles>
        @vite(['resources/css/watch.css'])
    </x-slot:styles>

    <x-slot:scripts>
        @vite(['resources/js/gif.js', 'resources/js/markdown.js', 'resources/js/emoji.js', 'resources/js/watch.js'])
    </x-slot:scripts>

    <x-slot:appArgument>
        episodes/{{ $episode->id }}/posts
    </x-slot:appArgument>

    <main>
        <x-back-link :url="route('episodes.details', $episode)" :label="$subject['label']" :title="__('Posts')" />

        <div class="pb-6 xl:safe-area-inset">
            <section class="pl-4 pr-4" data-composer-section>
                <livewire:components.post-composer :subject="$subject" />
            </section>

            @if ($hasPosts)
                <section class="mt-4 border-t border-primary">
                    <livewire:components.posts :episode="$episode" />
                </section>
            @else
                <x-empty-state :inset="false" icon="bubble_left_and_bubble_right_fill" :heading="__('No Posts')" :description="__('Be the first to say something about this episode.')" />
            @endif
        </div>

        <x-feed.post-modals />
    </main>
</x-base-layout>
