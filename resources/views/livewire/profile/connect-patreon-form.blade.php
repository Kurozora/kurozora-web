<div class="xl:safe-area-inset">
    <div class="flex flex-col gap-2 pl-4 pr-4">
        <x-settings.section>
            @if ($this->patreonConnection === null)
                <x-confirms-password class="block" wire:key="connect-patreon" wire:then="connectPatreon">
                    <x-settings.action-row wire:loading.attr="disabled">
                        {{ __('Connect Patreon') }}
                    </x-settings.action-row>
                </x-confirms-password>
            @else
                <x-confirms-password class="block" wire:key="disconnect-patreon" wire:then="disconnectPatreon">
                    <x-settings.action-row variant="destructive" wire:loading.attr="disabled">
                        {{ __('Disconnect Patreon') }}
                    </x-settings.action-row>
                </x-confirms-password>
            @endif
        </x-settings.section>

        @if ($this->patreonConnection === null)
            <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Connecting your Patreon account lets :x recognize you as one of its patrons.', ['x' => config('app.name')]) }}</p>
        @elseif ($this->patreonConnection->is_active_patron)
            <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Your Patreon account is connected, and :x recognizes you as one of its patrons.', ['x' => config('app.name')]) }}</p>
        @else
            <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Your Patreon account is connected, but it doesn’t have an active :x membership.', ['x' => config('app.name')]) }}</p>
        @endif
    </div>
</div>
