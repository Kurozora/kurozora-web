<div class="xl:safe-area-inset">
    <div class="flex flex-col gap-4 pl-4 pr-4">
        <div class="flex flex-wrap items-center gap-4">
            <x-select class="flex-1 min-w-48" wire:model.live="action" aria-label="{{ __('Action') }}">
                <option value="">{{ __('Every action') }}</option>
                @foreach ($this->actionNames as $actionValue => $actionName)
                    <option value="{{ $actionValue }}">{{ $actionName }}</option>
                @endforeach
            </x-select>

            <x-search-field class="flex-1 min-w-48" model="username" :placeholder="__('Staff member’s username')" />
        </div>

        <div class="flex flex-col bg-secondary rounded-xl overflow-hidden">
            @forelse ($this->actions as $staffAction)
                @php
                    $subject = $subjectOf($staffAction);
                @endphp

                <article class="flex items-start gap-3 pt-3 pb-3 pl-4 pr-4 [&+&]:border-t [&+&]:border-primary" wire:key="staff-action-{{ $staffAction->id }}">
                    <x-user.avatar class="w-8 h-8" :user="$staffAction->user" />

                    <div class="flex flex-col flex-1 min-w-0 gap-1">
                        <p class="font-semibold">{{ $staffAction->action?->description }}</p>

                        @if ($subject['url'] === null)
                            <div class="flex items-center gap-2 text-sm">
                                <x-staff.table-image :image="$subject['image']" :shape="$subject['imageShape']" symbol="list_bullet" :is-blurred="$subject['isNSFW']" />
                                <span class="break-words">{{ $subject['name'] }}</span>

                                @if ($subject['isNSFW'])
                                    <x-staff.nsfw-badge />
                                @endif
                            </div>
                        @else
                            <a class="flex items-center gap-2 text-sm hover:underline" href="{{ $subject['url'] }}" wire:navigate>
                                <x-staff.table-image :image="$subject['image']" :shape="$subject['imageShape']" symbol="list_bullet" :is-blurred="$subject['isNSFW']" />
                                <span class="break-words">{{ $subject['name'] }}</span>

                                @if ($subject['isNSFW'])
                                    <x-staff.nsfw-badge />
                                @endif
                            </a>
                        @endif

                        <p class="text-xs text-secondary">
                            {{ $staffAction->user?->username ?? __('System') }} · <time datetime="{{ $staffAction->created_at?->toIso8601String() }}">{{ $staffAction->created_at?->toDayDateTimeString() }}</time>
                        </p>

                        @foreach ($detailsOf($staffAction) as $detailLine)
                            <p class="text-xs font-mono text-secondary break-all">{{ $detailLine }}</p>
                        @endforeach
                    </div>
                </article>
            @empty
                <p class="pt-3 pb-3 pl-4 pr-4 text-sm text-secondary">{{ __('No actions match.') }}</p>
            @endforelse
        </div>

        {{ $this->actions->links() }}
    </div>
</div>
