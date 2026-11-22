<div>
    @forelse ($viewings as $viewing)
        <div>
            <div class="flex items-center justify-between gap-2 pl-4 pr-4 pt-3 pb-3">
                <div>
                    <p class="text-sm font-semibold">{{ $viewing['date'] }}</p>

                    @if ($viewing['details'])
                        <p class="text-xs text-secondary">{{ $viewing['details'] }}</p>
                    @endif
                </div>

                <div class="flex shrink-0 gap-2">
                    <x-circle-button
                        title="{{ __('Edit Viewing') }}"
                        x-on:click="editViewing({{ Js::from($viewing['edit']) }})"
                    >
                        @svg('pencil', 'fill-current', ['width' => 12])
                    </x-circle-button>

                    <x-circle-button
                        title="{{ __('Remove Viewing') }}"
                        x-on:click="removeViewing({{ Js::from($viewing['key']) }})"
                    >
                        @svg('trash', 'fill-current', ['width' => 12])
                    </x-circle-button>
                </div>
            </div>

            <x-hr />
        </div>
    @empty
        <p class="pl-4 pr-4 pt-4 pb-4 text-sm text-secondary">{{ __('No viewings. This episode is now unwatched.') }}</p>
    @endforelse
</div>
