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
            <section class="mb-4">
                <x-feed.post-thread :post="$post" :is-detail-page="true" />
            </section>

            <section class="pb-4 pl-4 pr-4">
                @if ($post->reply_permission->isNot(\App\Enums\PostReplyPermission::Everyone))
                    <p class="flex items-center gap-2 pb-4 text-sm text-secondary">
                        @svg($post->reply_permission->symbol(), 'fill-current shrink-0', ['width' => '14', 'aria-hidden' => 'true'])
                        <span>{{ $post->reply_permission->audienceSummary() }}</span>
                    </p>
                @endif

                @if ($post->canBeRepliedToBy(auth()->user()))
                    <livewire:components.post-composer :parent-post="$continuesThread ? $lastPost : $post" :continues-thread="$continuesThread" />
                @endif
            </section>

            @if ($repliesCount)
                <section class="border-t border-primary">
                    <livewire:components.posts :parent-post="$post" :follow-up-id="$followUpID" />
                </section>
            @else
                <div class="border-t border-primary">
                    <x-empty-state :inset="false" icon="bubble_left_and_bubble_right_fill" :heading="__('No Replies')" :description="__('Be the first to reply to this post!')" />
                </div>
            @endif
        </div>

        <x-feed.post-modals />
    </main>
</x-base-layout>
