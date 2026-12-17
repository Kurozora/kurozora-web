<section class="flex flex-col gap-3 ml-4 mr-4 pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl">
    <h2 class="font-semibold">{{ __('Timeout') }}</h2>

    @if ($this->activeTimeout !== null)
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
            <p class="flex-1 min-w-0">
                {{ collect([
                    $this->activeTimeout->reason_key?->description,
                    $this->activeTimeout->is_permanent ? __('Permanent') : __('Until :x', ['x' => $this->activeTimeout->expires_at?->isoFormat('lll')]),
                    __('By :x', ['x' => $this->activeTimeout->issuedBy?->username ?? __('a removed account')]),
                ])->implode(' · ') }}
            </p>

            <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="revoke">{{ __('End Timeout') }}</button>
        </div>

        @if (filled($this->activeTimeout->note))
            <p class="text-sm text-secondary break-words">{{ $this->activeTimeout->note }}</p>
        @endif
    @elseif ($this->blocker !== null)
        <p class="text-sm text-secondary">{{ $this->blocker }}</p>
    @else
        <div class="flex flex-wrap gap-3">
            <div class="w-44">
                <label class="block text-sm font-semibold mb-2" for="user-timeout-duration">{{ __('Length') }}</label>
                <x-select id="user-timeout-duration" wire:model="duration">
                    <option value="">{{ __('Pick a length') }}</option>
                    @foreach (\App\Enums\TimeoutDuration::asSelectArray() as $durationValue => $durationName)
                        <option value="{{ $durationValue }}">{{ $durationName }}</option>
                    @endforeach
                </x-select>
            </div>

            <div class="w-44">
                <label class="block text-sm font-semibold mb-2" for="user-timeout-reason">{{ __('Reason') }}</label>
                <x-select id="user-timeout-reason" wire:model="reason">
                    <option value="">{{ __('Pick a reason') }}</option>
                    @foreach (\App\Enums\TimeoutReason::asSelectArray() as $reasonValue => $reasonName)
                        <option value="{{ $reasonValue }}">{{ $reasonName }}</option>
                    @endforeach
                </x-select>
            </div>

            <div class="flex-1 min-w-48">
                <label class="block text-sm font-semibold mb-2" for="user-timeout-note">{{ __('Note') }}</label>
                <x-input id="user-timeout-note" class="w-full" type="text" maxlength="2000" placeholder="{{ __('What did they do?') }}" wire:model="note" />
            </div>
        </div>

        <div class="flex items-center gap-4">
            <div class="flex-1 min-w-0 min-h-5 text-sm">
                <x-input-error for="duration" />
                <x-input-error for="reason" />
                <x-input-error for="note" />
            </div>

            <x-danger-button wire:click="issue" wire:loading.attr="disabled">{{ __('Time Out') }}</x-danger-button>
        </div>
    @endif
</section>
