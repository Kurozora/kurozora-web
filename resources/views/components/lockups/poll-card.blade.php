@php
    $kindClass = \App\Enums\PollKind::class;
    $optionCount = $options->count();
    $middle = ($optionCount - 1) / 2;
    $isTitles = $kind->is($kindClass::Titles);
    $shadowStyle = 'filter: drop-shadow(0 6px 9px rgba(0, 0, 0, 0.35));';
    $largeTextStyle = 'letter-spacing: -0.03em; line-height: 1;';
@endphp

<div {{ $attributes->merge(['class' => 'relative shrink-0 bg-secondary rounded-2xl overflow-hidden snap-normal snap-start', 'style' => 'width: 88%; max-width: 24rem;']) }}>
    <div class="relative overflow-hidden text-white" style="height: 14.5rem; background: {{ $background }};">
        @if (!$kind->is($kindClass::Words))
            <div class="absolute left-0 right-0 flex items-center justify-center" style="top: 2.75rem; height: 7rem;" aria-hidden="true">
                @if ($kind->is($kindClass::Pair))
                    @foreach ($options as $option)
                        <span class="flex flex-1 justify-center" style="{{ $shadowStyle }}">
                            <x-feed.poll-image :option="$option" :height="$imageHeight($loop->index)" />
                        </span>

                        @if ($loop->first)
                            <span class="absolute font-bold">{{ __('or') }}</span>
                        @endif
                    @endforeach
                @elseif ($showsArtwork())
                    @foreach ($options as $option)
                        <span
                            class="flex shrink-0"
                            style="{{ $shadowStyle }} margin-left: {{ $loop->first ? '0' : '-0.75rem' }}; z-index: {{ $isInFront($loop->index) ? $optionCount : $loop->index }}; {{ $isTitles ? 'transform: rotate(' . ($loop->index - $middle) * 5 . 'deg) translateY(' . abs($loop->index - $middle) * 0.25 . 'rem);' : '' }}"
                        >
                            <x-feed.poll-image :option="$option" :height="$imageHeight($loop->index)" />
                        </span>
                    @endforeach
                @elseif ($kind->isSplit())
                    @foreach ($options as $option)
                        <span class="flex-1 text-center font-bold" style="{{ $largeTextStyle }} font-size: {{ mb_strlen($option->title) > 5 ? '2.1rem' : '3.4rem' }};">{{ $option->title }}</span>
                    @endforeach
                @else
                    @php($characterCount = mb_strlen($options->pluck('title')->join('')))

                    @foreach ($options as $option)
                        <span
                            class="font-bold"
                            @if ($kind->is($kindClass::Emoji))
                                style="line-height: 1; margin: 0 0.4rem; font-size: {{ 4 - $loop->index * 0.45 }}rem;"
                            @else
                                style="{{ $largeTextStyle }} margin: 0 0.45rem; opacity: {{ 1 - $loop->index * 0.16 }}; font-size: {{ $characterCount > 14 ? '1.6rem' : (mb_strlen($option->title) > 3 ? '1.9rem' : '3rem') }};"
                            @endif
                        >{{ $option->title }}</span>
                    @endforeach
                @endif
            </div>

            <div class="absolute left-0 right-0 bottom-0" style="height: 55%; background: linear-gradient(transparent, rgba(0, 0, 0, 0.72));"></div>
        @endif

        <p class="absolute font-bold uppercase rounded-full" style="top: 0.75rem; left: 0.75rem; padding: 0.25rem 0.7rem; font-size: 0.7rem; letter-spacing: 0.03em; background: rgba(255, 255, 255, 0.85); color: #1c1c22;">{{ $status }}</p>

        <div class="absolute left-0 right-0 bottom-0 pr-4 pb-3 pl-4">
            <p class="text-xs font-semibold uppercase" style="letter-spacing: 0.05em; opacity: 0.8;">{{ $caption }}</p>

            @if ($kind->is($kindClass::Words))
                <p class="font-bold" style="display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 5; overflow: hidden; margin-top: 0.25rem; line-height: 1.15; letter-spacing: -0.02em; font-size: {{ mb_strlen($question) > 70 ? '1.25rem' : '1.75rem' }};">{{ $question }}</p>
            @else
                <p class="text-lg font-bold leading-tight line-clamp-2">{{ $question }}</p>
            @endif
        </div>
    </div>

    <div class="flex items-center gap-3 pt-3 pr-4 pb-3 pl-4">
        <x-user.avatar class="w-10" :user="$post->user" />

        <div class="flex-1 min-w-0">
            <p class="font-semibold leading-tight truncate">{{ $post->user->username }}</p>
            <p class="text-sm text-secondary">{{ $poll->votes_count === 1 ? __(':x vote', ['x' => 1]) : __(':x votes', ['x' => number_format($poll->votes_count)]) }}</p>
        </div>

        <span class="shrink-0 pt-1.5 pr-4 pb-1.5 pl-4 bg-tertiary text-sm font-bold text-tint rounded-full" aria-hidden="true">{{ $takesVote ? __('Vote') : __('View') }}</span>
    </div>

    <a class="absolute top-0 left-0 w-full h-full" style="z-index: 9;" href="{{ route('feed.details', $post) }}" aria-label="{{ $question }}" wire:navigate></a>
</div>