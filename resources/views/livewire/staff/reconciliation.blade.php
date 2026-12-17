<div class="flex flex-col gap-8 pl-4 pr-4 xl:safe-area-inset">
    @if ($this->runs->isEmpty())
        <p class="pt-3 pb-3 pl-4 pr-4 bg-secondary text-sm text-secondary rounded-xl">{{ __('No reconciliation has run yet.') }}</p>
    @else
        <x-select wire:model.live="runID" aria-label="{{ __('Run') }}">
            @foreach ($this->runs as $listedRun)
                <option value="{{ $listedRun->id }}">{{ __(':x · :y · :z', ['x' => $listedRun->started_at?->toDayDateTimeString(), 'y' => $listedRun->source, 'z' => $listedRun->environment]) }}</option>
            @endforeach
        </x-select>
    @endif

    @if ($this->run !== null)
        @php
            $run = $this->run;
            $sections = [
                __('Purchase History') => [
                    __('Period') => __(':x to :y', ['x' => $run->since?->toFormattedDateString(), 'y' => $run->until?->toFormattedDateString()]),
                    __('People') => $run->users_total,
                    __('With a Transaction to Check') => $run->users_with_anchors,
                    __('Skipped') => $run->users_skipped,
                    __('Errored') => $run->users_errored,
                    __('Apple Transactions') => $run->apple_transactions,
                    __('In Both') => $run->local_present,
                    __('Missing Here') => $run->local_missing,
                    __('Only Here') => $run->local_orphan,
                ],
                __('Server Notifications') => [
                    __('Apple Notifications') => $run->notifications_total,
                    __('In Both') => $run->notifications_present,
                    __('Missing Here') => $run->notifications_missing,
                ],
                __('Apple API') => [
                    __('Calls') => $run->api_calls,
                    __('Retries') => $run->api_retries,
                    __('Rate Limited') => $run->rate_limit_hits,
                    __('Took') => $run->started_at !== null && $run->completed_at !== null ? $run->started_at->diffForHumans($run->completed_at, true) : __('Unfinished'),
                ],
            ];
        @endphp

        @foreach ($sections as $sectionName => $rows)
            <section wire:key="reconciliation-{{ $run->id }}-{{ $loop->index }}">
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ $sectionName }}</h2>

                <div class="bg-secondary rounded-xl">
                    @foreach ($rows as $label => $value)
                        <x-edit.row :label="$label">
                            <span class="text-right text-secondary tabular-nums">{{ is_int($value) ? number_format($value) : $value }}</span>
                        </x-edit.row>
                    @endforeach
                </div>
            </section>
        @endforeach

        <section>
            <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('People Affected') }}</h2>

            <div class="flex flex-col bg-secondary rounded-xl overflow-hidden">
                @forelse ($this->impacts as $impact)
                    @php
                        $impactUser = $this->impactUsers[$impact->user_id] ?? null;
                    @endphp

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 min-h-11 pt-2 pb-2 pl-4 pr-4 [&+&]:border-t [&+&]:border-primary" wire:key="impact-{{ $impact->id }}">
                        <div class="flex flex-col flex-1 min-w-48">
                            @if ($impactUser === null)
                                <p class="break-words">{{ __('Missing account') }}</p>
                            @else
                                <a class="text-tint break-words hover:underline" href="{{ route('staff.users.show', $impactUser) }}" wire:navigate>{{ $impactUser->username }}</a>
                            @endif

                            <p class="text-xs text-secondary">
                                {{ trans_choice('{1} 1 missing transaction|[2,*] :count missing transactions', $impact->missing_transactions) }}
                                · {{ __('Pro :x → :y', ['x' => $impact->before_pro ? __('yes') : __('no'), 'y' => $impact->after_pro ? __('yes') : __('no')]) }}
                                · {{ __('Plus :x → :y', ['x' => $impact->before_plus ? __('yes') : __('no'), 'y' => $impact->after_plus ? __('yes') : __('no')]) }}
                            </p>

                            @if ($impact->applied_at !== null)
                                <p @class(['text-xs', 'text-red-500' => $impact->applied_error !== null, 'text-secondary' => $impact->applied_error === null])>
                                    {{ $impact->applied_error ?? trans_choice('{0} Applied :date, nothing new|{1} Applied :date, 1 transaction|[2,*] Applied :date, :count transactions', (int) $impact->applied_count, ['date' => $impact->applied_at->toFormattedDateString()]) }}
                                </p>
                            @endif
                        </div>

                        <button type="button" class="shrink-0 text-sm text-tint cursor-pointer hover:underline" wire:click="apply({{ $impact->id }})" wire:loading.attr="disabled">{{ $impact->applied_at === null ? __('Apply') : __('Apply Again') }}</button>
                    </div>
                @empty
                    <p class="pt-3 pb-3 pl-4 pr-4 text-sm text-secondary">{{ __('Nobody’s access changes.') }}</p>
                @endforelse
            </div>

            <p class="mt-2 pl-1 text-xs text-secondary">{{ __('Apply fetches the person’s purchase history from Apple and verifies it like the app does. It only adds what’s missing.') }}</p>
        </section>

        <section>
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3 pl-1">
                <h2 class="text-lg font-bold">{{ __('Transactions') }}</h2>

                <x-select wire:model.live="rowStatus" aria-label="{{ __('Status') }}">
                    @foreach ($this->statusNames as $status => $statusName)
                        <option value="{{ $status }}">{{ $statusName }}</option>
                    @endforeach
                </x-select>
            </div>

            <div class="flex flex-col bg-secondary rounded-xl overflow-hidden">
                @forelse ($this->rows ?? [] as $reconciliationRow)
                    <div class="flex flex-col gap-0.5 pt-2 pb-2 pl-4 pr-4 [&+&]:border-t [&+&]:border-primary" wire:key="reconciliation-row-{{ $reconciliationRow->id }}">
                        <p class="text-sm break-all">{{ $reconciliationRow->product_id ?? $reconciliationRow->notification_uuid }}</p>
                        <p class="text-xs font-mono text-secondary break-all">{{ __(':x · transaction :y · original :z', ['x' => $reconciliationRow->source, 'y' => $reconciliationRow->transaction_id ?? __('none'), 'z' => $reconciliationRow->original_transaction_id ?? __('none')]) }}</p>
                    </div>
                @empty
                    <p class="pt-3 pb-3 pl-4 pr-4 text-sm text-secondary">{{ __('None.') }}</p>
                @endforelse
            </div>

            @if ($this->rows !== null)
                <div class="mt-3">
                    {{ $this->rows->links() }}
                </div>
            @endif
        </section>
    @endif
</div>
