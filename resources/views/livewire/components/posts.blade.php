<div
    @if ($user !== null)
        x-data="profilePosts({{ Js::from(['filter' => $filter, 'sort' => $sort, 'showsHighlights' => $this->showsHighlights]) }})"
        @if (auth()->user()?->is($user))
            x-on:post-submitted.camel.window="reload()"
            x-on:post-highlighted.window="syncHighlight($event.detail)"
        @endif
    @endif
>
    @if ($user !== null)
        <div class="mb-4 pl-4 pr-4 xl:safe-area-inset-scroll">
            <x-user.post-tabs :filter="$filter" :sort="$sort" :shows-highlights="$this->showsHighlights" />
        </div>
    @endif

    @if ($user !== null)
        <div x-show="showsShowcase" wire:ignore>
            <x-user.showcase :user="$user" />
        </div>
    @endif

    <div
        @class([
            'relative flex flex-col',
            'gap-6 pl-4 pr-4 xl:safe-area-inset-scroll transition duration-200' => $user !== null,
        ])
        @if ($user !== null)
            style="--row-inset: 5.5rem; display: none;"
            x-show="!showsShowcase"
            x-bind:class="{ 'opacity-50': loading }"
            x-bind:aria-busy="loading"
        @elseif ($parentPost === null)
            data-posts
            data-feed-latest="{{ $this->latestID }}"
        @endif
    >
        @island(name: 'posts')
            @foreach ($this->posts as $post)
                @if ($user !== null)
                    <div class="flex flex-col" wire:key="{{ $filter }}-{{ $sort }}-{{ $post->id }}">
                        <x-feed.post-thread :post="$post" :is-on-profile="true" />
                    </div>
                @else
                    <x-feed.post-thread :post="$post" :thread-parent-id="$parentPost?->id" />
                @endif
            @endforeach

            @if ($user !== null && $this->posts->isEmpty() && $this->posts->onFirstPage())
                <x-empty-state
                    wire:key="empty-{{ $filter }}"
                    :inset="false"
                    icon="bubble_left_and_bubble_right_fill"
                    :heading="match ($filter) {
                        'replies' => __('No Replies'),
                        'highlights' => __('No Highlights'),
                        'reposts' => __('No Reposts'),
                        default => __('No Posts'),
                    }"
                />
            @endif

            <x-load-more
                wire:key="more-{{ $filter }}-{{ $sort }}-{{ $this->posts->cursor()?->encode() }}"
                :paginator="$this->posts"
                island="posts"
                :action="'loadMore(' . \Illuminate\Support\Js::from($this->posts->nextCursor()?->encode()) . ')'"
            />
        @endisland
    </div>

    @if ($following && $this->posts->isEmpty())
        <div data-feed-empty>
            <x-empty-state :inset="false" icon="bubble_left_and_bubble_right_fill" :heading="__('No Posts')" :description="__('Follow people and their posts will show up here.')" />
        </div>
    @endif

    @if ($bookmarked && $this->posts->isEmpty())
        <x-empty-state :inset="false" icon="bookmark_fill" :heading="__('No Bookmarks')" :description="__('Bookmark a post to find it here later.')" />
    @endif

    <div class="flex justify-center {{ $user !== null ? 'xl:safe-area-inset' : '' }}">
        <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
    </div>
</div>
