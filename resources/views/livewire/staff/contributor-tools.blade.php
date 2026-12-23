<div class="flex flex-col gap-6 pl-4 pr-4" data-unsaved-changes="{{ $this->hasUnsavedChanges ? 'true' : 'false' }}">
    <x-settings.section :title="__('Contributor')">
        <div class="flex items-center justify-between gap-3 h-11 pl-4 pr-4">
            <span>{{ __('Tier') }}</span>
            <span class="text-secondary">{{ $this->summary['tier'] }}</span>
        </div>

        @if ($this->summary['earnedTier'] !== $this->summary['tier'])
            <x-settings.separator />

            <div class="flex items-center justify-between gap-3 h-11 pl-4 pr-4">
                <span>{{ __('Earned Tier') }}</span>
                <span class="text-secondary">{{ $this->summary['earnedTier'] }}</span>
            </div>
        @endif

        <x-settings.separator />

        <div class="flex items-center justify-between gap-3 h-11 pl-4 pr-4">
            <span>{{ __('Waiting for Review') }}</span>
            <span class="text-secondary">{{ $this->summary['pending'] }}</span>
        </div>

        <x-settings.separator />

        <div class="flex items-center justify-between gap-3 h-11 pl-4 pr-4">
            <span>{{ __('Live') }}</span>
            <span class="text-secondary">{{ $this->summary['applied'] }}</span>
        </div>

        <x-settings.separator />

        <div class="flex items-center justify-between gap-3 h-11 pl-4 pr-4">
            <span>{{ __('Rejected') }}</span>
            <span class="text-secondary">{{ $this->summary['rejected'] }}</span>
        </div>
    </x-settings.section>

    @if ($result !== null)
        <div class="flex flex-col gap-2 pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl">
            <p class="text-sm">{{ $result }}</p>

            @foreach ($skippedChanges as $skippedChange)
                <p class="text-sm text-secondary">{{ $skippedChange['title'] }} · {{ $skippedChange['field'] }}</p>
            @endforeach
        </div>
    @endif

    <x-input-error for="tools" />

    <x-settings.section>
        @can('edit-catalog')
            <x-settings.action-row variant="destructive" wire:click="startRollback">
                {{ __('Roll Back Changes') }}
            </x-settings.action-row>
        @endcan

        @can('administer')
            <x-settings.separator />

            <x-settings.action-row variant="destructive" wire:click="startRollback(true)">
                {{ __('Freeze') }}
            </x-settings.action-row>
        @endcan

        @can('moderate')
            <x-settings.separator />

            <x-settings.action-row variant="destructive" wire:click="startReset">
                {{ __('Send Back to Newcomer') }}
            </x-settings.action-row>
        @endcan
    </x-settings.section>

    <x-dialog-modal model="isRollingBack" maxWidth="md">
        <x-slot:title>
            {{ $isFreezing ? __('Freeze :x', ['x' => $user->username]) : __('Roll Back :x', ['x' => $user->username]) }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4">
                <p class="text-sm">{{ $isFreezing ? __('Reverts the account’s changes in the period, withdraws its changes waiting for review, and puts it in a timeout.') : __('Reverts the account’s changes in the period and withdraws its changes waiting for review.') }}</p>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="tools-period">{{ __('Period') }}</label>

                    <x-select id="tools-period" wire:model.live="period">
                        @foreach ($this->periods as $periodKey => $periodName)
                            <option value="{{ $periodKey }}">{{ $periodName }}</option>
                        @endforeach
                    </x-select>

                    <p class="mt-1 text-sm text-secondary">{{ trans_choice('{0} No changes to revert.|{1} Reverts :count change.|[2,*] Reverts :count changes.', $this->rollbackCounts['reverted']) }}</p>
                    <p class="text-sm text-secondary">{{ trans_choice('{0} Nothing waiting for review.|{1} Withdraws :count change waiting for review.|[2,*] Withdraws :count changes waiting for review.', $this->rollbackCounts['withdrawn']) }}</p>
                </div>

                @if ($isFreezing)
                    <div>
                        <label class="block text-sm font-semibold mb-2" for="tools-duration">{{ __('Timeout') }}</label>

                        <x-select id="tools-duration" wire:model="duration">
                            @foreach ($durations as $durationValue => $durationName)
                                <option value="{{ $durationValue }}">{{ $durationName }}</option>
                            @endforeach
                        </x-select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-2" for="tools-reason">{{ __('Reason') }}</label>

                        <x-select id="tools-reason" wire:model="reasonKey">
                            <option value="">{{ __('Choose a reason') }}</option>

                            @foreach ($reasons as $reasonValue => $reasonName)
                                <option value="{{ $reasonValue }}">{{ $reasonName }}</option>
                            @endforeach
                        </x-select>

                        <x-input-error for="reasonKey" class="mt-1" />
                    </div>
                @endif

                <div>
                    <label class="block text-sm font-semibold mb-2" for="tools-note">{{ __('Note') }}</label>

                    <x-textarea id="tools-note" rows="3" maxlength="1000" placeholder="{{ __('What did this person do?') }}" wire:model="note" />

                    <x-input-error for="note" class="mt-1" />
                </div>

                <x-auth.identity-confirmation :methods="$this->identityMethods" :method="$this->identityMethod" focus-on="confirming-rollback">
                    <x-slot:passkey>
                        <p class="text-sm">{{ __('The owner is told. Use your passkey to confirm it’s you.') }}</p>
                    </x-slot:passkey>

                    <x-slot:apple>
                        <p class="text-sm">{{ __('The owner is told. Sign in with Apple to confirm it’s you.') }}</p>
                    </x-slot:apple>

                    <x-slot:password>
                        <p class="text-sm">{{ __('The owner is told. Enter your password to confirm it’s you.') }}</p>
                    </x-slot:password>

                    <x-input type="password" class="mt-1 block w-3/4" placeholder="{{ __('Password') }}"
                             data-identity-password
                             wire:model="password"
                             wire:keydown.enter="rollBack" />
                </x-auth.identity-confirmation>

                <x-input-error for="password" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="$set('isRollingBack', false)" wire:loading.attr="disabled">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-danger-button class="ml-2" data-confirms-identity="rollBack" wire:loading.attr="disabled">
                {{ $isFreezing ? __('Freeze') : __('Roll Back') }}
            </x-danger-button>
        </x-slot:footer>
    </x-dialog-modal>

    <x-dialog-modal model="isResetting" maxWidth="md">
        <x-slot:title>
            {{ __('Send :x Back to Newcomer?', ['x' => $user->username]) }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <p class="text-sm">{{ __('Every change the account suggests waits for review again. Its record only counts changes decided from now on.') }}</p>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="$set('isResetting', false)">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-danger-button class="ml-2" wire:click="resetTier" wire:loading.attr="disabled">
                {{ __('Send Back') }}
            </x-danger-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
