<section class="xl:safe-area-inset">
    @if ($list === 'blocked')
        <div class="relative flex flex-wrap gap-4 justify-between pl-4 pr-4">
            @island(name: 'blocked')
                @if ($this->startsList)
                    <x-load-previous :paginator="$this->entries" island="blocked" />
                @endif

                @foreach ($this->entries as $blockedUser)
                    <div
                        class="contents"
                        x-data="{ blocked: true, busy: false }"
                        x-on:user-blocked.window="if ($event.detail.id === {{ $blockedUser->id }}) { blocked = $event.detail.blocked; busy = false }"
                        x-on:user-actions-failed.window="busy = false"
                    >
                        <x-lockups.user-lockup :user="$blockedUser" :is-row="false" x-show="blocked">
                            <x-slot:trailingAction>
                                <x-button
                                    class="bg-red-500! hover:bg-red-600!"
                                    x-on:click="busy = true; Livewire.dispatch('user-block', { id: {{ $blockedUser->id }} })"
                                    x-bind:disabled="busy"
                                >
                                    {{ __('Blocked') }}
                                </x-button>
                            </x-slot:trailingAction>
                        </x-lockups.user-lockup>
                    </div>
                @endforeach

                @if ($this->endsList)
                    <x-load-more :paginator="$this->entries" island="blocked" />
                @endif
            @endisland

            <div class="w-64 md:w-80 grow"></div>
            <div class="w-64 md:w-80 grow"></div>
        </div>
    @elseif ($list === 'muted')
        <div class="relative flex flex-wrap gap-4 justify-between pl-4 pr-4">
            @island(name: 'muted')
                @if ($this->startsList)
                    <x-load-previous :paginator="$this->entries" island="muted" />
                @endif

                @foreach ($this->entries as $mutedUser)
                    <div
                        class="contents"
                        x-data="{ muted: true, busy: false }"
                        x-on:user-muted.window="if ($event.detail.id === {{ $mutedUser->id }}) { muted = $event.detail.muted; busy = false }"
                        x-on:user-actions-failed.window="busy = false"
                    >
                        <x-lockups.user-lockup :user="$mutedUser" :is-row="false">
                            <x-slot:trailingAction>
                                <x-outlined-button
                                    x-on:click="busy = true; Livewire.dispatch('user-mute', { id: {{ $mutedUser->id }} })"
                                    x-bind:disabled="busy"
                                >
                                    <span x-text="muted ? {{ Js::from(__('Unmute')) }} : {{ Js::from(__('Mute')) }}">{{ __('Unmute') }}</span>
                                </x-outlined-button>
                            </x-slot:trailingAction>
                        </x-lockups.user-lockup>
                    </div>
                @endforeach

                @if ($this->endsList)
                    <x-load-more :paginator="$this->entries" island="muted" />
                @endif
            @endisland

            <div class="w-64 md:w-80 grow"></div>
            <div class="w-64 md:w-80 grow"></div>
        </div>
    @else
        <x-rows.container :lockup="$list === 'achievements' ? 'achievement' : 'user'" :is-row="false" class="relative">
            @island(name: 'entries')
                @if ($this->startsList)
                    <x-load-previous :paginator="$this->entries" island="entries" />
                @endif

                @foreach ($this->entries as $entry)
                    @if ($list === 'achievements')
                        <x-lockups.achievement-lockup :achievement="$entry" />
                    @else
                        <x-lockups.user-lockup :user="$entry" :is-row="false" />
                    @endif
                @endforeach

                @if ($this->endsList)
                    <x-load-more :paginator="$this->entries" island="entries" />
                @endif
            @endisland
        </x-rows.container>
    @endif

    <div class="flex justify-center">
        <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
    </div>
</section>
