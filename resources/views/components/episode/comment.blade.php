<article class="flex gap-2 pt-2 pr-4 pb-2 pl-4" data-comment>
    <a class="relative block shrink-0 w-7 h-7 rounded-full overflow-hidden bg-secondary" tabindex="-1" aria-hidden="true" wire:navigate data-comment-profile data-comment-image>
        <img class="w-full h-full object-cover" width="28" height="28" decoding="async" data-comment-avatar>
        <span class="absolute top-0 left-0 w-full h-full border border-solid border-black/20 rounded-full"></span>
    </a>

    <div class="flex-1 min-w-0">
        <p class="flex items-baseline gap-1 text-sm" data-comment-line>
            <a class="font-semibold truncate" wire:navigate data-comment-profile data-comment-name></a>
            <button class="shrink-0 text-xs text-tint font-semibold tabular-nums" type="button" title="{{ __('Go to This Moment') }}" data-comment-time></button>
            <time class="shrink-0 text-xs text-secondary" data-comment-age></time>
            <span class="inline-flex items-center self-center shrink-0 gap-1 text-xs text-secondary font-semibold" data-comment-spoiler>
                @svg('eye_slash_fill', 'fill-current', ['width' => 14])
                {{ __('Spoiler') }}
            </span>
            <span class="self-center shrink-0 pr-2 pl-2 bg-tint btn-text-tinted text-xs font-semibold rounded-full" data-comment-well-liked>{{ __('Well Liked') }}</span>
        </p>

        <div class="relative" data-comment-text>
            <div class="leading-snug" data-comment-content></div>
            <button class="absolute top-0 left-0 w-full h-full text-sm font-semibold text-left" type="button" data-comment-cover>{{ __('Show Spoiler') }}</button>
        </div>

        <button class="flex items-center gap-1 mt-1 text-xs text-tint font-semibold" type="button" title="{{ __('Replies') }}" data-comment-replies>
            @svg('bubble_left_and_bubble_right_fill', 'fill-current', ['width' => 14])
            <span data-comment-reply-count></span>
        </button>
    </div>

    <div class="flex items-center shrink-0 gap-1 text-xs text-secondary">
        <button class="inline-flex items-center justify-center w-6 h-8" type="button" title="{{ __('More') }}" aria-label="{{ __('More') }}" aria-haspopup="menu" aria-expanded="false" data-comment-more>
            @svg('ellipsis', 'fill-current', ['width' => 14])
        </button>

        <button class="inline-flex items-center justify-end gap-1 h-8 tabular-nums" style="min-width: 2.25rem;" type="button" title="{{ __('Like') }}" aria-label="{{ __('Like') }}" aria-pressed="false" data-comment-heart>
            <span data-comment-heart-count></span>
            @svg('heart_fill', 'fill-current', ['width' => 14])
        </button>
    </div>
</article>
