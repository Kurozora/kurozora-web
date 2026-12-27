<x-settings-layout active="privacy" :page-title="__('Muted Conversations')" :back-url="route('profile.settings.privacy')" :back-label="__('Privacy')">
    <div class="xl:safe-area-inset">
        <div class="flex flex-col gap-6 pl-4 pr-4">
            <p class="text-sm text-secondary">{{ __('You won’t see these conversations in your feed, or get notifications from them.') }}</p>

            @if ($conversations->isEmpty())
                <x-empty-state :inset="false" :heading="__('No Muted Conversations')" :description="__('You haven’t muted any conversations yet.')" />
            @else
                <x-settings.section>
                    @foreach ($conversations as $conversation)
                        <div
                            class="flex items-center justify-between gap-4 pt-2 pb-2 pl-4 pr-4 {{ $loop->last ? '' : 'border-b border-primary' }}"
                            x-data="{ muted: true, busy: false }"
                            x-on:feed-message-muted.window="if ($event.detail.id === {{ $conversation['feedMessage']->id }}) { muted = $event.detail.muted; busy = false }"
                            x-on:user-actions-failed.window="busy = false"
                        >
                            <a class="flex flex-col min-w-0" href="{{ route('feed.details', $conversation['feedMessage']) }}" wire:navigate>
                                <span class="truncate font-semibold">{{ $conversation['feedMessage']->user->username }}</span>
                                <span class="truncate text-sm text-secondary">{{ $conversation['excerpt'] }}</span>
                            </a>

                            <x-outlined-button
                                class="shrink-0"
                                x-on:click="busy = true; Livewire.dispatch('feed-message-mute', { id: {{ $conversation['feedMessage']->id }}, muted: !muted })"
                                x-bind:disabled="busy"
                            >
                                <span x-text="muted ? {{ Js::from(__('Unmute')) }} : {{ Js::from(__('Mute')) }}">{{ __('Unmute') }}</span>
                            </x-outlined-button>
                        </div>
                    @endforeach
                </x-settings.section>
            @endif
        </div>
    </div>
</x-settings-layout>
