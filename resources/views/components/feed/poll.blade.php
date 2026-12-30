@props(['post'])

@php
    $results = $post->poll->resultsFor(auth()->user());
    $poll = [
        'id' => $post->id,
        'poll' => $results,
        'authenticated' => auth()->check(),
        'signInUrl' => route('sign-in'),
    ];
@endphp

<div
    {{ $attributes->merge(['class' => 'flex flex-col gap-2']) }}
    x-data="postPoll({{ Js::from($poll) }})"
    x-on:post-poll-voted.window="sync($event.detail)"
    x-on:user-actions-failed.window="busy = false"
    role="group"
    aria-label="{{ __('Poll') }}"
>
    @foreach ($results['options'] as $index => $option)
        <button
            type="button"
            class="relative flex items-center justify-between gap-2 w-full h-9 pl-3 pr-3 text-sm text-left bg-secondary rounded-md overflow-hidden"
            x-on:click="vote({{ $index }})"
            x-bind:aria-disabled="busy || showsResults"
            x-bind:style="showsResults && { cursor: 'default' }"
        >
            <span
                class="absolute top-0 left-0 h-full"
                style="background-color: var(--tint-color); opacity: 0.2; width: 0; transition: width 300ms ease-out;"
                x-bind:style="{ width: showsResults ? percentage({{ $index }}) + '%' : '0' }"
            ></span>

            <span class="relative flex items-center gap-2 min-w-0">
                @if ($post->poll->options[$index]->subject !== null)
                    <x-feed.poll-image :option="$post->poll->options[$index]" height="1.75rem" />
                @endif

                <span class="truncate">{{ $post->poll->options[$index]->name() }}</span>

                <span class="shrink-0" x-show="votedOptionID === '{{ $option['id'] }}'" @if ($results['votedOptionID'] !== $option['id']) style="display: none;" @endif>
                    @svg('checkmark', 'fill-current', ['width' => '12', 'aria-hidden' => 'true'])
                    <span class="sr-only">{{ __('Your vote') }}</span>
                </span>
            </span>

            <span class="relative shrink-0 text-secondary" x-text="showsResults ? percentage({{ $index }}) + '%' : ''"></span>
        </button>
    @endforeach

    <p class="text-xs text-secondary">
        <span x-text="voteLabel({{ Js::from(__(':x vote')) }}, {{ Js::from(__(':x votes')) }})">{{ $results['voteCount'] === 1 ? __(':x vote', ['x' => 1]) : __(':x votes', ['x' => $results['voteCount']]) }}</span>
        ·
        <span>{{ $post->poll->hasEnded() ? __('Final results') : __(':x left', ['x' => $post->poll->ends_at->diffForHumans(['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE])]) }}</span>
        @if ($post->poll->closesWith !== null)
            <span class="block">{{ \App\Support\PollRelease::closingLine($post->poll) }}</span>
        @endif
    </p>
</div>
