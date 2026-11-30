@if ($blockedUsers->count())
    <section class="xl:safe-area-inset" data-paginated="blocked">
        <div class="flex flex-wrap gap-4 justify-between pl-4 pr-4">
            @foreach ($blockedUsers as $blockedUser)
                <div
                    class="contents"
                    x-data="{ blocked: true, busy: false }"
                    x-on:user-blocked.window="if ($event.detail.id === {{ $blockedUser->id }}) { blocked = $event.detail.blocked; busy = false }"
                    x-on:user-actions-failed.window="busy = false"
                >
                    <x-lockups.user-lockup :user="$blockedUser" :is-row="false" x-show="blocked">
                        <x-slot:trailingAction>
                            <x-button
                                class="!bg-red-500 hover:!bg-red-600"
                                x-on:click="busy = true; Livewire.dispatch('user-block', { id: {{ $blockedUser->id }} })"
                                x-bind:disabled="busy"
                            >
                                {{ __('Blocked') }}
                            </x-button>
                        </x-slot:trailingAction>
                    </x-lockups.user-lockup>
                </div>
            @endforeach

            <div class="w-64 md:w-80 flex-grow"></div>
            <div class="w-64 md:w-80 flex-grow"></div>
        </div>

        <div class="mt-4 pl-4 pr-4">
            {{ $blockedUsers->links() }}
        </div>
    </section>
@else
    <x-empty-state :heading="__('No Blocked Accounts')" :description="__('You haven’t blocked anyone yet.')" />
@endif
