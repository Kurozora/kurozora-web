<div class="flex flex-col gap-4 pl-4 pr-4 xl:safe-area-inset">
    <div class="flex flex-wrap items-center gap-4">
        <x-select class="flex-1 min-w-48" wire:model.live="action" aria-label="{{ __('Action') }}">
            <option value="">{{ __('Every action') }}</option>
            @foreach ($this->actionNames as $actionValue => $actionName)
                <option value="{{ $actionValue }}">{{ $actionName }}</option>
            @endforeach
        </x-select>

        <x-input class="flex-1 min-w-48" type="search" autocomplete="off" placeholder="{{ __('Staff member’s username') }}" aria-label="{{ __('Staff member’s username') }}" wire:model.live.debounce.300ms="username" />
    </div>

    <div class="flex flex-col bg-secondary rounded-xl overflow-hidden">
        @forelse ($this->actions as $staffAction)
            @php
                $subject = $subjectOf($staffAction);
            @endphp

            <article class="flex flex-col gap-1 pt-3 pb-3 pl-4 pr-4 [&+&]:border-t [&+&]:border-primary" wire:key="staff-action-{{ $staffAction->id }}">
                <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
                    <p class="font-semibold">{{ $staffAction->action?->description }}</p>

                    @if ($subject['url'] === null)
                        <p class="text-sm text-secondary break-words">{{ $subject['name'] }}</p>
                    @else
                        <a class="text-sm text-tint break-words hover:underline" href="{{ $subject['url'] }}" wire:navigate>{{ $subject['name'] }}</a>
                    @endif
                </div>

                <p class="text-xs text-secondary">
                    {{ $staffAction->user?->username ?? __('System') }} · <time datetime="{{ $staffAction->created_at?->toIso8601String() }}">{{ $staffAction->created_at?->toDayDateTimeString() }}</time>
                </p>

                @foreach ($detailsOf($staffAction) as $detailLine)
                    <p class="text-xs font-mono text-secondary break-all">{{ $detailLine }}</p>
                @endforeach
            </article>
        @empty
            <p class="pt-3 pb-3 pl-4 pr-4 text-sm text-secondary">{{ __('No actions match.') }}</p>
        @endforelse
    </div>

    {{ $this->actions->links() }}
</div>
