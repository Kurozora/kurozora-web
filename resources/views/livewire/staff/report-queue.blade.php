<div class="xl:safe-area-inset">
    <div class="flex flex-col gap-4 pl-4 pr-4">
        <x-segmented-control
            :label="__('Reported Content')"
            :options="[0 => __('Open'), 1 => __('Resolved')]"
            :selected="(int) $isShowingResolved"
            variant="secondary"
            wire-model="isShowingResolved"
        />

        @forelse ($this->groups as $group)
            @php
                $card = $this->cards[$group->reportable_type . ':' . $group->reportable_id] ?? null;
                $groupReports = $reportsOf($group);
            @endphp

            <section class="flex flex-col gap-3" wire:key="report-group-{{ md5($group->reportable_type . $group->reportable_id) }}">
                @if ($card === null)
                    <p class="pt-4 pb-4 pl-4 pr-4 bg-secondary text-sm text-secondary rounded-xl">{{ __('This :x was already removed.', ['x' => mb_strtolower(\App\Support\ModeratedItemCards::kindName($group->reportable_type))]) }}</p>
                @else
                    <x-staff.moderated-card :card="$card" :text-save-arguments="$isShowingResolved ? null : [$group->reportable_type, (int) $group->reportable_id]">
                        <x-slot:toggles>
                            <span class="text-secondary">{{ $card['kind'] }}</span>
                        </x-slot:toggles>

                        <x-slot:actions>
                            @if ($card['url'] !== null)
                                <a class="text-tint hover:underline" href="{{ $card['url'] }}" wire:navigate>{{ __('View') }}</a>
                            @endif

                            @if ($card['user'] !== null)
                                <a class="text-tint no-external-icon hover:underline" href="{{ route('staff.users.show', $card['user']) }}#timeout" wire:navigate>{{ __('Time Out') }}</a>
                            @endif
                        </x-slot:actions>
                    </x-staff.moderated-card>
                @endif

                <div class="flex flex-col ml-6 bg-secondary rounded-xl overflow-hidden">
                    @foreach ($groupReports as $report)
                        <div class="flex items-start gap-3 pt-3 pb-3 pl-4 pr-4 [&+&]:border-t [&+&]:border-primary" wire:key="report-{{ $report->id }}">
                            <x-user.avatar class="w-8 h-8" :user="$report->user" />

                            <div class="flex flex-col flex-1 min-w-0 gap-0.5">
                                <p class="text-sm">
                                    <span class="font-semibold">{{ $this->reasonOf($report) }}</span>
                                    <span class="text-secondary">· {{ $report->user?->username ?? __('Deleted account') }} · {{ $report->created_at?->diffForHumans() }}</span>
                                </p>

                                @if (filled($report->details))
                                    <p class="text-sm whitespace-pre-line break-words">{{ $report->details }}</p>
                                @endif

                                @if ($report->resolved_at !== null)
                                    <p class="text-xs text-secondary">{{ __(':x by :y, :z', ['x' => $report->resolution?->description, 'y' => $report->resolvedBy?->username ?? __('Deleted account'), 'z' => $report->resolved_at->diffForHumans()]) }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach

                    @if (!$isShowingResolved)
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 pt-3 pb-3 pl-4 pr-4 border-t border-primary text-sm">
                            <p class="flex-1 min-w-48 text-secondary">{{ trans_choice('{1} Dismiss keeps it. Remove deletes it. Either closes the report.|[2,*] Dismiss keeps it. Remove deletes it. Either closes all :count reports.', $groupReports->count()) }}</p>

                            <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="dismiss(@js($group->reportable_type), {{ (int) $group->reportable_id }})" wire:loading.attr="disabled">{{ __('Dismiss') }}</button>

                            <span class="inline-flex justify-end w-28" x-data="{ isConfirming: false }">
                                <button type="button" class="text-red-500 cursor-pointer hover:underline" x-show="!isConfirming" x-on:click="isConfirming = true">{{ __('Remove') }}</button>
                                <button type="button" class="text-red-500 cursor-pointer hover:underline" x-show="isConfirming" x-cloak wire:click="remove(@js($group->reportable_type), {{ (int) $group->reportable_id }})">{{ __('Remove for Good') }}</button>
                            </span>
                        </div>
                    @endif
                </div>
            </section>
        @empty
            <p class="pt-3 pb-3 pl-4 pr-4 bg-secondary text-sm text-secondary rounded-xl">{{ $isShowingResolved ? __('No reports were resolved yet.') : __('No reports are waiting.') }}</p>
        @endforelse

        {{ $this->groups->links() }}
    </div>
</div>
