<div class="flex flex-col gap-4 pl-4 pr-4 xl:safe-area-inset">
    <x-segmented-control
        :label="__('Reported Content')"
        :options="[0 => __('Open'), 1 => __('Resolved')]"
        :selected="(int) $isShowingResolved"
        variant="secondary"
        wire-model="isShowingResolved"
    />

    <div class="flex flex-col gap-3">
        @forelse ($this->reports as $report)
            @php
                $reportable = $report->reportable;
            @endphp

            <article class="flex flex-col gap-2 pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl" wire:key="report-{{ $report->id }}">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                    <span class="font-semibold">{{ $kindOf($reportable) }}</span>
                    <span class="text-secondary">{{ $reasonOf($report) }}</span>
                    <time class="text-secondary" datetime="{{ $report->created_at?->toIso8601String() }}">{{ $report->created_at?->diffForHumans() }}</time>

                    @if ($reportable?->user !== null)
                        <a class="ml-auto text-tint hover:underline" href="{{ route('staff.users.show', $reportable->user) }}" wire:navigate>{{ __('By :x', ['x' => $reportable->user->username]) }}</a>
                    @endif
                </div>

                @if ($textOf($reportable) !== '')
                    <p class="text-sm whitespace-pre-line break-words">{{ $textOf($reportable) }}</p>
                @endif

                @if (filled($report->details))
                    <p class="text-sm text-secondary break-words">{{ __('Reporter’s note: :x', ['x' => $report->details]) }}</p>
                @endif

                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                    <span class="text-secondary">{{ __('Reported by :x', ['x' => $report->user?->username ?? __('a removed account')]) }}</span>

                    @if ($report->resolved_at === null)
                        <button type="button" class="ml-auto text-tint cursor-pointer hover:underline" wire:click="dismiss({{ $report->id }})">{{ __('Dismiss') }}</button>

                        @if ($reportable !== null)
                            <button type="button" class="text-red-500 cursor-pointer hover:underline" wire:click="remove({{ $report->id }})">{{ __('Remove') }}</button>
                        @endif
                    @else
                        <span class="ml-auto text-secondary">{{ __(':x by :y :z', ['x' => $report->resolution?->description, 'y' => $report->resolvedBy?->username ?? __('a removed account'), 'z' => $report->resolved_at->diffForHumans()]) }}</span>
                    @endif
                </div>
            </article>
        @empty
            <p class="pt-3 pb-3 pl-4 pr-4 bg-secondary text-sm text-secondary rounded-xl">{{ $isShowingResolved ? __('No resolved reports yet.') : __('No reports need attention.') }}</p>
        @endforelse
    </div>

    {{ $this->reports->links() }}
</div>
