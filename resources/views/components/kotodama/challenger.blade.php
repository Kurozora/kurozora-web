@props(['challenger'])

<div class="flex w-full max-w-md items-center gap-3 rounded-xl border border-primary bg-secondary pt-3 pr-3 pb-3 pl-3">
    <x-profile-image-view class="w-10 h-10 shrink-0" :user="$challenger->user" />

    <div class="flex flex-col flex-1 min-w-0">
        <p class="text-sm font-semibold text-primary truncate">{{ __(':x challenged you', ['x' => $challenger->user?->username]) }}</p>

        <p class="text-xs text-secondary">
            @if($challenger->status?->is(\App\Enums\Minigames\Kotodama\GameStatus::Won))
                {{ __('Solved in :guesses/:max', ['guesses' => $challenger->guess_count, 'max' => \App\Models\Minigames\Kotodama\Game::MAX_GUESSES]) }}
            @else
                {{ __('Out of guesses') }}
            @endif
        </p>
    </div>

    <div class="flex flex-col gap-px shrink-0" aria-hidden="true">
        @foreach($challenger->guesses as $guess)
            <div class="flex gap-px">
                @foreach(str_split($guess->feedback) as $feedback)
                    <span @class([
                        'w-3 h-3 rounded-xs',
                        'kotodama-tile-hit' => $feedback === \App\Enums\Minigames\Kotodama\Feedback::Hit,
                        'kotodama-tile-present' => $feedback === \App\Enums\Minigames\Kotodama\Feedback::Present,
                        'kotodama-tile-miss' => $feedback === \App\Enums\Minigames\Kotodama\Feedback::Miss,
                    ])></span>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
