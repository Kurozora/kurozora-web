@props(['list', 'authors', 'isReply' => false])

@php($isBefore = $list === 'before')

<template x-for="(post, index) in {{ $list }}" :key="post.key">
    <div class="flex gap-2">
        <div class="flex flex-col items-center w-12 shrink-0">
            <x-feed.composer.author-avatar :authors="$authors" />
            <div class="grow border-l border-primary" x-show="{{ $isBefore ? 'true' : 'index < after.length - 1' }}"></div>
        </div>

        <div class="flex flex-col flex-1 min-w-0 pb-4 {{ $isReply ? 'gap-1' : 'gap-4' }}">
            @if ($isBefore && !$isReply)
                <template x-if="index === 0">
                    <x-feed.composer.audience-row />
                </template>
            @endif

            <div
                class="flex flex-col {{ $isReply ? 'gap-1' : 'gap-4' }}"
                style="cursor: text"
                role="button"
                tabindex="0"
                x-bind:aria-label="{{ Js::from(__('Edit post :x')) }}.replace(':x', {{ $isBefore ? 'index + 1' : 'before.length + index + 2' }})"
                x-on:click="activate(post.key)"
                x-on:keydown.enter.prevent.stop="activate(post.key)"
            >
                <div class="whitespace-pre-wrap wrap-break-word pointer-events-none" x-bind:style="{ minHeight: editorHeight({{ $isBefore ? 'index === 0' : 'false' }}) }"><span style="color: var(--bg-tertiary-color)" x-show="post.content === ''" x-text="placeholder({{ $isBefore ? 'index === 0' : 'false' }})"></span><span x-html="post.html"></span></div>

                <template x-if="post.gifs.length > 0">
                    <div class="relative w-full max-w-prose aspect-video rounded-2xl overflow-hidden" x-on:contextmenu.prevent>
                        <template x-for="(gif, gifIndex) in post.gifs" :key="gifIndex">
                            <div x-bind:style="window.markdown.galleryTileStyle(gifIndex, post.gifs.length)">
                                <img :src="gif.previewUrl" class="w-full h-full object-cover pointer-events-none" alt="" draggable="false">
                            </div>
                        </template>
                    </div>
                </template>

                <p class="text-sm text-secondary truncate" x-bind:class="{ 'hidden': post.poll === null }" x-text="pollSummary(post.poll)"></p>
                <p class="text-sm text-secondary truncate" x-bind:class="{ 'hidden': post.card === null }" x-text="cardSummary(post.card)"></p>
                <p class="text-sm text-secondary truncate" x-bind:class="{ 'hidden': post.board === null }" x-text="post.board?.title"></p>
                <p class="text-sm text-secondary truncate" x-bind:class="{ 'hidden': post.recap === null }" x-text="post.recap?.title"></p>
                <p class="text-sm text-secondary truncate" x-bind:class="{ 'hidden': post.room === null }" x-text="post.room?.name"></p>
            </div>
        </div>
    </div>
</template>
