<div>
    <div
        @class([
            'relative flex flex-col',
            'gap-6 pl-4 pr-4 xl:safe-area-inset-scroll' => $user !== null,
        ])
        @if ($parentMessage === null && $user === null)
            style="content-visibility: auto;"
            data-feed-messages
        @endif
    >
        @island(name: 'messages')
            @foreach ($this->feedMessages as $feedMessage)
                <x-feed.message-lockup :feed-message="$feedMessage" :thread-parent-id="$parentMessage?->id" />
            @endforeach

            <x-load-more :paginator="$this->feedMessages" island="messages" :action="'loadMore(' . \Illuminate\Support\Js::from($this->feedMessages->nextCursor()?->encode()) . ')'" />
        @endisland
    </div>

    <div class="flex justify-center">
        <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
    </div>
</div>
