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
        <link rel="canonical" href="{{ route('feed.details', $post) }}">
    </x-slot:meta>

    <x-slot:styles>
        @vite(['resources/css/watch.css'])
    </x-slot:styles>

    <x-slot:scripts>
        @vite(['resources/js/gif.js', 'resources/js/markdown.js', 'resources/js/emoji.js', 'resources/js/watch.js'])
    </x-slot:scripts>

    <main>
        <x-back-link :url="route('feed.index')" :label="__('Feed')" :title="__('Post')" :keeps-scroll="true">
            <p class="text-secondary">{{ trans_choice('{1} :x reply|[2,*] :x replies', $repliesCount, ['x' => $repliesCount]) }}</p>
        </x-back-link>

        <div class="pb-6 xl:safe-area-inset">
            <section>
                <x-feed.post-thread :post="$post" :is-detail-page="true" />
            </section>

            @if ($post->canBeRepliedToBy(auth()->user()))
                <section class="pt-4 pb-4 pl-4 pr-4 border-b border-primary" data-composer-reply-section>
                    <livewire:components.post-composer :parent-post="$continuesThread ? $lastPost : $post" :continues-thread="$continuesThread" :opened-post-i-d="$post->id" />
                </section>
            @else
                <section class="sm:hidden">
                    <livewire:components.post-composer />
                </section>
            @endif

            @if ($repliesCount)
                <section>
                    <livewire:components.posts :parent-post="$post" :follow-up-id="$followUpID" />
                </section>
            @elseif ($relatedPosts->isEmpty())
                <x-empty-state :inset="false" icon="bubble_left_and_bubble_right_fill" :heading="__('No Replies')" :description="__('Be the first to reply to this post!')" />
            @endif

            @if ($relatedPosts->isNotEmpty())
                <section data-related-posts>
                    <header class="flex flex-col pt-4 pr-4 pb-3 pl-4 border-b border-primary">
                        <h2 class="text-xl font-bold">{{ __('Discover more') }}</h2>
                        <p class="text-sm text-secondary">{{ __('Sourced from across :x', ['x' => config('app.name')]) }}</p>
                    </header>

                    @foreach ($relatedPosts as $relatedPost)
                        <x-feed.post-lockup :post="$relatedPost" />
                    @endforeach
                </section>
            @endif
        </div>

        <x-feed.post-modals />
    </main>
</x-base-layout>
