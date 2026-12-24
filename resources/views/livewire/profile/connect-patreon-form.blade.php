<div class="xl:safe-area-inset">
    <div class="flex flex-col gap-2 pl-4 pr-4">
        <x-settings.section>
            <x-confirms-password class="block" wire:then="connectPatreon">
                <x-settings.action-row wire:loading.attr="disabled">
                    {{ __('Connect Patreon') }}
                </x-settings.action-row>
            </x-confirms-password>
        </x-settings.section>

        <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Connecting your Patreon account lets :x recognize you as one of its patrons.', ['x' => config('app.name')]) }}</p>
    </div>
</div>
