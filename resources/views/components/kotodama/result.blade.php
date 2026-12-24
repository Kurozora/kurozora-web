@props(['game', 'mode', 'shareText', 'challenger' => null, 'challengeText' => null, 'challengeURL' => null])

<div
    class="mt-6 w-full max-w-md rounded-xl border border-primary bg-secondary pl-5 pr-5 pt-5 pb-5"
    role="dialog"
    aria-live="polite"
>
    <h2 class="text-xl font-bold text-center mb-2 text-primary">
        @if($game->status?->is(\App\Enums\Minigames\Kotodama\GameStatus::Won))
            {{ __('Solved in :guesses/:max', ['guesses' => $game->guess_count, 'max' => \App\Models\Minigames\Kotodama\Game::MAX_GUESSES]) }}
        @else
            {{ __('Out of guesses. The answer was ":answer".', ['answer' => strtoupper($game->word->answer)]) }}
        @endif
    </h2>

    @if($challenger)
        <p class="text-sm font-semibold text-center text-primary mb-2">
            @if($game->versusScore() < $challenger->versusScore())
                {{ __('You beat :x.', ['x' => $challenger->user?->username]) }}
            @elseif($game->versusScore() > $challenger->versusScore())
                {{ __(':x wins this one.', ['x' => $challenger->user?->username]) }}
            @else
                {{ __('You tied with :x.', ['x' => $challenger->user?->username]) }}
            @endif
        </p>
    @endif

    @php
        $hintCount = $game->word->getHintImageUrl() === null ? 2 : 1;
        $hintText = collect($game->word->getHints($hintCount))->implode("\n");
    @endphp

    @if($hintText)
        <p class="text-sm text-secondary text-center mb-3 whitespace-pre-line">{{ __('Hint: :text', ['text' => $hintText]) }}</p>
    @endif

    @if($game->word->getSubjectKind())
        <div class="flex justify-center mt-3 mb-3">
            <div>
                <x-kotodama.subject-lockup :word="$game->word" />
            </div>
        </div>
    @endif

    @if($shareText)
        <pre class="whitespace-pre-wrap text-center font-mono text-sm leading-none bg-primary text-primary rounded-sm pl-2 pr-2 pt-2 pb-2 select-all">{{ $shareText }}</pre>

        <div class="flex justify-center mt-3 gap-2 flex-wrap" x-data="{ copied: false, linkCopied: false, shareText: @js($shareText), challengeText: @js($challengeText), challengeURL: @js($challengeURL) }">
            <x-button
                type="button"
                x-on:click="navigator.clipboard.writeText(shareText).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
            >
                <span class="grid">
                    <span class="col-start-1 row-start-1" x-bind:class="{ 'invisible': copied }">{{ __('Copy to clipboard') }}</span>
                    <span class="col-start-1 row-start-1 invisible" x-bind:class="{ 'invisible': !copied }">{{ __('Copied!') }}</span>
                </span>
            </x-button>

            @if($challengeURL)
                <x-outlined-button
                    type="button"
                    x-on:click="
                        const copyLink = () => navigator.clipboard.writeText(challengeText + ' ' + challengeURL).then(() => { linkCopied = true; setTimeout(() => linkCopied = false, 2000) })

                        if (!navigator.share) {
                            return copyLink()
                        }

                        navigator.share({ text: challengeText, url: challengeURL }).catch((error) => {
                            if (error.name !== 'AbortError') {
                                copyLink()
                            }
                        })
                    "
                >
                    <span class="grid">
                        <span class="col-start-1 row-start-1" x-bind:class="{ 'invisible': linkCopied }">{{ __('Challenge a Friend') }}</span>
                        <span class="col-start-1 row-start-1 invisible" x-bind:class="{ 'invisible': !linkCopied }">{{ __('Link Copied!') }}</span>
                    </span>
                </x-outlined-button>
            @elseif($challengeText)
                <x-outlined-link-button :href="route('sign-in')" wire:navigate>
                    {{ __('Challenge a Friend') }}
                </x-outlined-link-button>
            @endif

            @if($mode->is(\App\Enums\Minigames\Kotodama\GameMode::Unlimited))
                <x-outlined-button wire:click="next">
                    {{ __('Play Unlimited') }}
                </x-outlined-button>
            @else
                <x-outlined-link-button :href="route('kotodama.unlimited')" wire:navigate>
                    {{ __('Play Unlimited') }}
                </x-outlined-link-button>
            @endif
        </div>
    @endif

</div>
