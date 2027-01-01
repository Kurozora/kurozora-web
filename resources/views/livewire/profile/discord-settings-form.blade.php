@php
    $isConnected = $this->discordConnection !== null;
@endphp

<div class="flex flex-col gap-6 pl-4 pr-4">
    <div class="flex flex-col gap-2">
        <x-settings.section>
            @if ($isConnected)
                <x-confirms-password class="block" wire:key="disconnect-discord" wire:then="disconnectDiscord">
                    <x-settings.action-row variant="destructive" wire:loading.attr="disabled">
                        {{ __('Disconnect Discord') }}
                    </x-settings.action-row>
                </x-confirms-password>
            @else
                <x-confirms-password class="block" wire:key="connect-discord" wire:then="connectDiscord">
                    <x-settings.action-row wire:loading.attr="disabled">
                        {{ __('Connect Discord') }}
                    </x-settings.action-row>
                </x-confirms-password>
            @endif
        </x-settings.section>

        <p class="pl-4 pr-4 text-sm text-secondary truncate">
            @if ($isConnected)
                {{ __('Connected as :x.', ['x' => $this->discordConnection->username]) }}
            @else
                {{ __('Connect your account to use Rich Presence.') }}
            @endif
        </p>
    </div>

    <div class="flex flex-col gap-2">
        <x-settings.section>
            <div class="flex items-center h-11 pl-4 pr-4">
                <x-checkbox :trailing="true" :disabled="!$isConnected" wire:model.live="isEnabled">{{ __('Rich Presence') }}</x-checkbox>
            </div>

            <x-settings.separator />

            <x-settings.select-row :title="__('Image')" :value="\App\Enums\DiscordPresenceImage::getDescription((int) $presenceImage)" :disabled="!$isConnected || !$isEnabled" wire:model.live="presenceImage">
                @foreach (\App\Enums\DiscordPresenceImage::asSelectArray() as $value => $title)
                    <option value="{{ $value }}">{{ $title }}</option>
                @endforeach
            </x-settings.select-row>

            <x-settings.separator />

            <x-settings.select-row :title="__('Activity Name')" :value="\App\Enums\DiscordActivityName::getDescription((int) $activityName)" :disabled="!$isConnected || !$isEnabled" wire:model.live="activityName">
                @foreach (\App\Enums\DiscordActivityName::asSelectArray() as $value => $title)
                    <option value="{{ $value }}">{{ $title }}</option>
                @endforeach
            </x-settings.select-row>
        </x-settings.section>

        <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Needs :x Connect on your computer.', ['x' => config('app.name')]) }}</p>
    </div>
</div>
