@if ($fragment)
    <div data-feed-page data-feed-latest="{{ $latestId }}">
        @foreach ($posts as $post)
            <x-feed.post-lockup :post="$post" />
        @endforeach
    </div>
@else
    <div
        data-feed-list="{{ $following ? 'following' : 'for-you' }}"
        data-feed-url="{{ route('feed.section', $following ? ['tab' => 'following'] : [], false) }}"
        data-feed-label-one="{{ __('Show :x post', ['x' => ':x']) }}"
        data-feed-label-many="{{ __('Show :x posts', ['x' => ':x']) }}"
        @if ($deferred) hidden @endif
    >
        <div class="text-center" data-feed-newer hidden>
            <button class="w-full pt-4 pb-4 font-semibold text-tint border-b border-primary hover:bg-tertiary focus:bg-secondary" data-feed-show-newer></button>
        </div>

        <livewire:components.posts :following="$following" :defer="$deferred" />
    </div>
@endif
