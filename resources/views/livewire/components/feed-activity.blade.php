<section class="mt-4 xl:safe-area-inset">
    <div @class(['relative flex flex-col', 'gap-4 pl-4 pr-4' => $tab === 'reshares'])>
        @island(name: 'activity')
            @if ($this->startsList)
                <x-load-previous :paginator="$this->activity" island="activity" />
            @endif

            @foreach ($this->activity as $message)
                @if ($tab === 'quotes')
                    <x-feed.message-lockup :feed-message="$message" key="quote-{{ $message->id }}" />
                @elseif ($message->user)
                    <x-lockups.user-lockup :user="$message->user" :is-row="false" key="reshare-user-{{ $message->user->id }}" />
                @endif
            @endforeach

            @if ($this->endsList)
                <x-load-more :paginator="$this->activity" island="activity" />
            @endif
        @endisland
    </div>

    <div class="flex justify-center">
        <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
    </div>
</section>
