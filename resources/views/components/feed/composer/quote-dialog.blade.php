@php($lists = [
    'bookmarks' => ['title' => __('Bookmarks'), 'empty' => __('No Bookmarks'), 'detail' => __('Only you can see your bookmarks.')],
    'likes' => ['title' => __('Likes'), 'empty' => __('No Likes'), 'detail' => __('Posts you like will appear here.')],
    'posts' => ['title' => __('Your Posts'), 'empty' => __('No Posts'), 'detail' => __('Posts you write will appear here.')],
])

<x-feed.composer.dialog name="quote" :title="__('Choose a Post to Quote')" x-on:scroll.capture.debounce.50ms="loadMoreQuotesNearEnd()">
    <x-slot:accessory>
        <x-segmented-control
            variant="secondary"
            :label="__('Choose a Post to Quote')"
            :options="array_map(fn (array $details) => $details['title'], $lists)"
            selected="bookmarks"
            expression="quoteList"
            x-on:click="$event.target.dataset.segment && showQuotes($event.target.dataset.segment)"
        />
    </x-slot:accessory>

    <template x-for="(post, index) in quotes[quoteList]?.posts ?? []" :key="post.id">
        <button
            type="button"
            class="block w-full pt-3 pr-4 pb-3 pl-4 text-left border-primary hover:bg-tertiary"
            x-bind:class="{ 'opacity-50': !post.isQuotable, 'border-t': index > 0 }"
            x-bind:disabled="!post.isQuotable"
            x-bind:title="post.isQuotable ? null : {{ Js::from(__('You can’t repost a post for followers')) }}"
            x-on:contextmenu.prevent
            x-on:click="closeDialog(); $nextTick(() => setQuote(post))"
        >
            <span class="block pointer-events-none" x-html="post.html"></span>
        </button>
    </template>

    <div class="flex justify-center pt-8 pb-8" x-show="isLoadingQuotes">
        <x-spinner :width="32" />
    </div>

    @foreach ($lists as $list => $details)
        <div class="pt-8 pr-4 pl-4 text-center" style="display: none;" x-show="quoteList === '{{ $list }}' && quotes['{{ $list }}']?.posts.length === 0">
            <p class="font-semibold">{{ $details['empty'] }}</p>
            <p class="text-sm text-secondary">{{ $details['detail'] }}</p>
        </div>
    @endforeach
</x-feed.composer.dialog>
