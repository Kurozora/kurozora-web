<div>
    <div
        @class([
            'relative flex flex-col',
            'gap-6 pl-4 pr-4 xl:safe-area-inset-scroll' => $user !== null,
        ])
        @if ($parentPost === null && $user === null)
            data-posts
            data-feed-latest="{{ $this->latestID }}"
        @endif
    >
        @island(name: 'posts')
            @foreach ($this->posts as $post)
                <x-feed.post-lockup :post="$post" :thread-parent-id="$parentPost?->id" :is-on-profile="$user !== null" />
            @endforeach

            <x-load-more :paginator="$this->posts" island="posts" :action="'loadMore(' . \Illuminate\Support\Js::from($this->posts->nextCursor()?->encode()) . ')'" />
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
