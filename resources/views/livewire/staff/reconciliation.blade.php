<div class="xl:safe-area-inset">
    <div class="flex flex-col gap-8 pl-4 pr-4">
        @if ($this->runs->isEmpty())
            <p class="pt-3 pb-3 pl-4 pr-4 bg-secondary text-sm text-secondary rounded-xl">{{ __('No reconciliation has run yet.') }}</p>
        @else
            <div class="flex flex-col gap-2">
                <x-select wire:model.live="runID" aria-label="{{ __('Run') }}">
                    @foreach ($this->runs as $listedRun)
                        <option value="{{ $listedRun->id }}">{{ __(':x · :y', ['x' => $listedRun->started_at?->toDayDateTimeString(), 'y' => $listedRun->environment]) }}</option>
                    @endforeach
                </x-select>

                <p class="pl-1 text-sm text-secondary">{{ __('A reconciliation compares what Apple says people bought with what Kurozora recorded, so missing purchases can be added and access fixed.') }}</p>
            </div>
        @endif

        @if ($this->run !== null)
            @php
                $run = $this->run;
                $appleTransactions = (int) $run->apple_transactions;
                $notifications = (int) $run->notifications_total;
            @endphp

            <section>
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Purchases') }}</h2>

                <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4 bg-secondary rounded-xl">
                    <p class="text-lg font-semibold">
                        {{ trans_choice('{0} Apple listed no purchases from :from to :to.|{1} Apple listed 1 purchase from :from to :to.|[2,*] Apple listed :count purchases from :from to :to.', $appleTransactions, ['from' => $run->since?->isoFormat('ll'), 'to' => $run->until?->isoFormat('ll')]) }}
                    </p>

                    <x-stats.segmented-bar :title="__('Purchases')" :segments="[
                        ['label' => __('Recorded here'), 'value' => (int) $run->local_present, 'status' => 'good'],
                        ['label' => __('Only here'), 'value' => (int) $run->local_orphan, 'status' => 'warning'],
                        ['label' => __('Missing here'), 'value' => (int) $run->local_missing, 'status' => 'critical'],
                    ]" />

                    <p class="text-sm text-secondary">{{ __('Checked :x of :y people with purchases. :z failed to load from Apple.', ['x' => number_format((int) $run->users_with_anchors), 'y' => number_format((int) $run->users_total), 'z' => number_format((int) $run->users_errored)]) }}</p>
                </div>
            </section>

            <section>
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Server Notifications') }}</h2>

                <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4 bg-secondary rounded-xl">
                    <p class="text-lg font-semibold">{{ trans_choice('{0} Apple sent no notifications.|{1} Apple sent 1 notification.|[2,*] Apple sent :count notifications.', $notifications) }}</p>

                    <x-stats.segmented-bar :title="__('Server Notifications')" :segments="[
                        ['label' => __('Received here'), 'value' => (int) $run->notifications_present, 'status' => 'good'],
                        ['label' => __('Missing here'), 'value' => (int) $run->notifications_missing, 'status' => 'critical'],
                    ]" />

                    <p class="text-sm text-secondary">{{ __('A missing notification means the server didn’t get a renewal, refund or expiry when it happened.') }}</p>
                </div>
            </section>

            <section>
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('The Run') }}</h2>

                <div class="flex flex-wrap gap-3">
                    <x-stats.tile class="flex-1 min-w-40" :label="__('Apple API Calls')" :value="(int) $run->api_calls" :detail="trans_choice('{0} No retries|{1} 1 retry|[2,*] :count retries', (int) $run->api_retries)" />
                    <x-stats.tile class="flex-1 min-w-40" :label="__('Rate Limited')" :value="(int) $run->rate_limit_hits" />
                    <x-stats.tile class="flex-1 min-w-40" :label="__('Took')" :value="$run->started_at !== null && $run->completed_at !== null ? $run->started_at->diffForHumans($run->completed_at, true) : __('Unfinished')" :detail="$run->started_at?->toDayDateTimeString()" />
                </div>
            </section>

            <section>
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('People Affected') }}</h2>

                <div class="flex flex-col bg-secondary rounded-xl overflow-hidden">
                    @forelse ($this->impacts as $impact)
                        @php
                            $impactUser = $this->impactUsers[$impact->user_id] ?? null;
                            $access = fn (bool $pro, bool $plus) => collect([$pro ? __('Pro') : null, $plus ? __('Kurozora+') : null])->filter()->implode(' + ') ?: __('Free');
                        @endphp

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 min-h-16 pt-3 pb-3 pl-4 pr-4 [&+&]:border-t [&+&]:border-primary" wire:key="impact-{{ $impact->id }}">
                            <x-user.avatar class="w-10 h-10" :user="$impactUser" />

                            <div class="flex flex-col flex-1 min-w-48">
                                @if ($impactUser === null)
                                    <p class="break-words">{{ __('Missing account') }}</p>
                                @else
                                    <a class="break-words hover:underline" href="{{ route('staff.users.show', $impactUser) }}" wire:navigate>{{ $impactUser->username }}</a>
                                @endif

                                <p class="text-xs text-secondary">
                                    {{ trans_choice('{1} 1 missing purchase|[2,*] :count missing purchases', (int) $impact->missing_transactions) }}
                                    · {{ __(':x now, :y after applying', ['x' => $access((bool) $impact->before_pro, (bool) $impact->before_plus), 'y' => $access((bool) $impact->after_pro, (bool) $impact->after_plus)]) }}
                                </p>

                                @if ($impact->applied_at !== null)
                                    <p @class(['text-xs', 'text-red-500' => $impact->applied_error !== null, 'text-secondary' => $impact->applied_error === null])>
                                        {{ $impact->applied_error ?? trans_choice('{0} Applied :date, nothing new|{1} Applied :date, 1 purchase|[2,*] Applied :date, :count purchases', (int) $impact->applied_count, ['date' => $impact->applied_at->isoFormat('ll')]) }}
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
                    <h2 class="text-lg font-bold">{{ __('Purchases and Notifications') }}</h2>

                    <x-select wire:model.live="rowStatus" aria-label="{{ __('Status') }}">
                        @foreach ($this->statusNames as $status => $statusName)
                            <option value="{{ $status }}">{{ $statusName }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div class="flex flex-col bg-secondary rounded-xl overflow-hidden">
                    @forelse ($this->rows ?? [] as $reconciliationRow)
                        @php
                            $rowUser = $this->rowUsers[$reconciliationRow->user_id] ?? null;
                            $purchasedAt = isset($reconciliationRow->payload['purchaseDate']) ? \Illuminate\Support\Carbon::createFromTimestampMs($reconciliationRow->payload['purchaseDate']) : null;
                            $productID = $reconciliationRow->product_id ?? ($reconciliationRow->payload['productId'] ?? null);
                        @endphp

                        <div class="flex items-center gap-3 min-h-14 pt-2 pb-2 pl-4 pr-4 [&+&]:border-t [&+&]:border-primary" wire:key="reconciliation-row-{{ $reconciliationRow->id }}">
                            <x-user.avatar class="w-8 h-8" :user="$rowUser" />

                            <div class="flex flex-col flex-1 min-w-0">
                                <p class="text-sm break-words">{{ $productID === null ? __('Server notification') : ($this->productNames[$productID] ?? $productID) }}</p>
                                <p class="text-xs text-secondary break-words">
                                    {{ $rowUser?->username ?? __('Unknown account') }}
                                    @if ($purchasedAt !== null)
                                        · {{ __('Bought :x', ['x' => $purchasedAt->isoFormat('ll')]) }}
                                    @endif
                                    · {{ $reconciliationRow->source === \App\Models\ReconciliationRow::SOURCE_HISTORY ? __('Purchase history') : __('Notification') }}
                                </p>
                            </div>

                            <span class="hidden shrink-0 text-xs font-mono text-secondary md:block">{{ $reconciliationRow->transaction_id ?? $reconciliationRow->notification_uuid }}</span>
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
</div>
