<div class="pl-4 pr-4 scroll-mt-26" id="timeout">
    <x-settings.section :title="__('Timeout')">
        @if ($this->activeTimeout !== null)
            <x-edit.row :label="__('Reason')">
                <span class="text-right">{{ $this->activeTimeout->reason_key?->description }}</span>
            </x-edit.row>

            <x-edit.row :label="__('Length')">
                <span class="text-right">{{ $this->activeTimeout->is_permanent ? __('Permanent') : __('Until :x', ['x' => $this->activeTimeout->expires_at?->isoFormat('lll')]) }}</span>
            </x-edit.row>

            <x-edit.row :label="__('Issued By')">
                <span class="text-right">{{ $this->activeTimeout->issuedBy?->username ?? __('Deleted account') }}</span>
            </x-edit.row>

            @if (filled($this->activeTimeout->note))
                <x-edit.row :label="__('Staff Note')" :is-stacked="true">
                    <p class="whitespace-pre-line break-words">{{ $this->activeTimeout->note }}</p>
                </x-edit.row>
            @endif

            <div class="flex items-center justify-end gap-4 ml-4 mr-4 min-h-14 border-t border-primary">
                <button type="button" class="pt-2 pb-2 pl-4 pr-4 bg-tint btn-text-tinted text-sm font-semibold rounded-lg cursor-pointer hover:bg-tint-800" wire:click="revoke" wire:loading.attr="disabled">{{ __('End Timeout') }}</button>
            </div>
        @elseif ($this->blocker !== null)
            <p class="flex items-center min-h-11 pl-4 pr-4 text-sm text-secondary">{{ $this->blocker }}</p>
        @else
            <x-edit.row :label="__('Length')" for="user-timeout-duration">
                <x-edit.select id="user-timeout-duration" :value="\App\Enums\TimeoutDuration::asSelectArray()[$duration] ?? __('Pick a length')" wire:model.live="duration">
                    <option value="">{{ __('Pick a length') }}</option>
                    @foreach (\App\Enums\TimeoutDuration::asSelectArray() as $durationValue => $durationName)
                        <option value="{{ $durationValue }}">{{ $durationName }}</option>
                    @endforeach
                </x-edit.select>
            </x-edit.row>

            <x-edit.row :label="__('Reason')" for="user-timeout-reason">
                <x-edit.select id="user-timeout-reason" :value="\App\Enums\TimeoutReason::asSelectArray()[$reason] ?? __('Pick a reason')" wire:model.live="reason">
                    <option value="">{{ __('Pick a reason') }}</option>
                    @foreach (\App\Enums\TimeoutReason::asSelectArray() as $reasonValue => $reasonName)
                        <option value="{{ $reasonValue }}">{{ $reasonName }}</option>
                    @endforeach
                </x-edit.select>
            </x-edit.row>

            <x-edit.row :label="__('Note')" for="user-timeout-note" :is-stacked="true">
                <x-edit.input id="user-timeout-note" align="left" maxlength="2000" placeholder="{{ __('What did they do?') }}" wire:model="note" />
            </x-edit.row>

            <div class="flex items-center gap-4 ml-4 mr-4 min-h-14 border-t border-primary">
                <div class="flex-1 min-w-0 text-sm">
                    <x-input-error for="duration" />
                    <x-input-error for="reason" />
                    <x-input-error for="note" />
                </div>

                <x-danger-button wire:click="issue" wire:loading.attr="disabled">{{ __('Time Out') }}</x-danger-button>
            </div>
        @endif
    </x-settings.section>
</div>
