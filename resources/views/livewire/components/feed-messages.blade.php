<div>
    <div
        @class([
            'relative flex flex-col',
            'gap-6 pl-4 pr-4 xl:safe-area-inset-scroll' => $user !== null,
        ])
        @if ($parentMessage === null && $user === null)
            data-feed-messages
            data-feed-latest="{{ $this->latestID }}"
        @endif
    >
        @island(name: 'messages')
            @foreach ($this->feedMessages as $feedMessage)
                <x-feed.message-lockup :feed-message="$feedMessage" :thread-parent-id="$parentMessage?->id" :is-on-profile="$user !== null" />
            @endforeach

            <x-load-more :paginator="$this->feedMessages" island="messages" :action="'loadMore(' . \Illuminate\Support\Js::from($this->feedMessages->nextCursor()?->encode()) . ')'" />
        @endisland
    </div>

    @if ($following && $this->feedMessages->isEmpty())
        <div data-feed-empty>
            <x-empty-state :inset="false" icon="bubble_left_and_bubble_right_fill" :heading="__('No Posts')" :description="__('Follow people and their posts will show up here.')" />
        </div>
    @endif

    @if ($bookmarked && $this->feedMessages->isEmpty())
        <x-empty-state :inset="false" icon="bookmark_fill" :heading="__('No Bookmarks')" :description="__('Bookmark a message to find it here later.')" />
    @endif

    <div class="flex justify-center {{ $user !== null ? 'xl:safe-area-inset' : '' }}">
        <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
    </div>
</div>
