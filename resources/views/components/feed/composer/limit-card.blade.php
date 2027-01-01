@php($offers = [
    [
        'limit' => \App\Models\Post::MAX_CONTENT_LENGTH,
        'message' => __('Leave a tip once and get Pro as a thank-you, with :x characters per post.', ['x' => number_format(\App\Models\Post::MAX_CONTENT_LENGTH_PRO)]),
        'url' => route('tip-jar'),
        'action' => __('Leave a Tip'),
    ],
    [
        'limit' => \App\Models\Post::MAX_CONTENT_LENGTH_PRO,
        'message' => __('Write up to :x characters per post with Kurozora+.', ['x' => number_format(\App\Models\Post::MAX_CONTENT_LENGTH_PLUS)]),
        'url' => route('kurozora-plus'),
        'action' => __('Upgrade to Kurozora+'),
    ],
])

@foreach ($offers as $offer)
    <div
        {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-3 mb-2 p-3 bg-secondary rounded-xl', 'style' => 'display: none;']) }}
        data-composer-limit
        role="status"
        x-show="isOverLimit && charLimit === {{ $offer['limit'] }}"
    >
        <span class="flex items-center justify-center w-6 h-6 shrink-0 rounded-full bg-tint btn-text-tinted">
            @svg('heart_fill', 'fill-current', ['width' => '12', 'aria-hidden' => 'true'])
        </span>

        <p class="flex-1 text-sm" style="min-width: 12rem;">{{ $offer['message'] }}</p>

        <x-link-button :href="$offer['url']" target="_blank">{{ $offer['action'] }}</x-link-button>
    </div>
@endforeach
