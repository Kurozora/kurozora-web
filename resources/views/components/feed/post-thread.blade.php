@props(['post', 'isDetailPage' => false, 'threadParentId' => null, 'isOnProfile' => false])

@php
    $followUps = $post->relationLoaded('threadPosts') ? $post->threadPosts : collect();
    $precedingIDs = [$post->id];
@endphp

@if ($followUps->isEmpty())
    <x-feed.post-lockup :post="$post" :is-detail-page="$isDetailPage" :thread-parent-id="$threadParentId" :is-on-profile="$isOnProfile" />
@else
    <div class="flex flex-col">
        <x-feed.post-lockup
            :post="$post"
            :is-detail-page="$isDetailPage"
            :thread-parent-id="$threadParentId"
            :is-on-profile="$isOnProfile"
            :is-connected-below="true"
        />

        @foreach ($followUps as $followUp)
            <x-feed.post-lockup
                :post="$followUp"
                :is-connected-above="true"
                :has-line-above="!$isDetailPage || !$loop->first"
                :is-connected-below="!$loop->last || $post->hasMoreThreadPosts"
            />

            @php($precedingIDs[] = $followUp->id)
        @endforeach

        @if ($post->hasMoreThreadPosts)
            <a
                class="flex items-center gap-2 pt-2 pr-4 pb-4 pl-4 text-tint border-b border-primary hover:bg-tertiary"
                href="{{ route('feed.details', $isDetailPage ? $followUps->last() : $post) }}"
                x-data="{ deleted: false, precedingIDs: {{ Js::from($precedingIDs) }} }"
                x-on:post-deleted.window="deleted = deleted || precedingIDs.includes($event.detail.id)"
                x-show="!deleted"
                wire:navigate.hover
            >
                <span class="flex justify-center w-12 shrink-0">
                    <x-user.avatar class="w-6" :user="$post->user" />
                </span>

                <span>{{ __('Show this thread') }}</span>
            </a>
        @endif
    </div>
@endif
