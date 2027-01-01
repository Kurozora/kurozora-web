@props(['post'])

@php
    $postedAt = $post->created_at->inUserTimezone();
    $viewsCount = (int) $post->views_count;
    $formattedViewsCount = $viewsCount < 1000 ? $viewsCount : number_shorten($viewsCount, 1, true);
@endphp

<div {{ $attributes->merge(['class' => 'relative flex flex-wrap items-center gap-1 text-secondary']) }}>
    <time datetime="{{ $post->created_at->toIso8601String() }}">{{ localized_date($postedAt, 'jm') }} · {{ localized_date($postedAt, 'yMd') }}</time>

    <span aria-hidden="true">·</span>

    <x-dropdown id="post-views-{{ $post->id }}" align="left" width="48" contentClasses="bg-secondary p-2" :auto-placement="true">
        <x-slot:trigger>
            <button type="button" class="hover:underline" aria-haspopup="dialog" x-bind:aria-expanded="open">{!! trans_choice('{1} :x View|[0,*] :x Views', $viewsCount, ['x' => '<strong class="text-primary">' . $formattedViewsCount . '</strong>']) !!}</button>
        </x-slot:trigger>

        <x-slot:content>
            <p class="font-semibold text-primary">{{ __('Views') }}</p>
            <p class="text-sm text-secondary">{!! __('Times this post was seen. To learn more, visit the :x.', ['x' => '<a class="text-tint hover:underline" href="' . route('kb.view-counts') . '" wire:navigate>' . __('Help Center') . '</a>']) !!}</p>
        </x-slot:content>
    </x-dropdown>
</div>

@if ($post->reply_permission->isNot(\App\Enums\PostReplyPermission::Everyone))
    <p class="relative flex items-center gap-1.5 text-sm text-secondary">
        @svg($post->reply_permission->symbol(), 'fill-current shrink-0', ['width' => '14', 'aria-hidden' => 'true'])
        <span>{{ (int) $post->user_id === auth()->id() ? $post->reply_permission->summary() : $post->reply_permission->audienceSummary() }}</span>
    </p>
@endif
