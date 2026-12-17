@props(['columns' => [], 'widths' => [], 'rows', 'sortMethod' => null, 'emptyText'])

<div {{ $attributes->merge(['class' => 'flex flex-col bg-secondary rounded-xl overflow-hidden']) }}>
    @if (!empty($columns))
        <div class="hidden items-center gap-3 min-h-9 pl-4 pr-4 border-b border-primary text-xs text-secondary md:flex" aria-hidden="true">
            @if ($sortMethod !== null)
                <span class="w-4 shrink-0"></span>
            @endif

            <span class="w-10 shrink-0"></span>
            <span class="flex-1 min-w-0">{{ __('Name') }}</span>

            @foreach ($columns as $columnKey => $column)
                <span class="{{ $widths[$columnKey] ?? 'w-28' }} shrink-0 text-right">{{ $column }}</span>
            @endforeach

            <span class="w-3 shrink-0"></span>
        </div>
    @endif

    <div class="flex flex-col" @if ($sortMethod !== null) wire:sort="{{ $sortMethod }}" @endif>
        @forelse ($rows as $row)
            <div class="flex bg-secondary hover:bg-tertiary [&+&]:border-t [&+&]:border-primary" wire:key="table-row-{{ $row['key'] }}" @if ($sortMethod !== null) wire:sort:item="{{ $row['key'] }}" @endif>
                @if ($sortMethod !== null)
                    <span class="flex items-center shrink-0 pl-4 pr-3 text-secondary cursor-grab active:cursor-grabbing" title="{{ __('Drag to reorder') }}" wire:sort:handle>
                        <span class="flex justify-center w-4">
                            @svg('line_3_horizontal', 'fill-current', ['width' => 14])
                        </span>
                    </span>
                @endif

                <a @class(['flex flex-1 items-center gap-3 min-w-0 min-h-16 pt-2 pb-2 pr-4', 'pl-4' => $sortMethod === null]) href="{{ $row['url'] }}" draggable="false" wire:navigate>
                    <x-staff.table-image :image="$row['image'] ?? null" :shape="$row['imageShape'] ?? 'square'" :symbol="$row['symbol'] ?? 'list_bullet'" :label="$row['label']" :is-blurred="$row['isNSFW'] ?? false" />

                    <span class="flex flex-col flex-1 min-w-0">
                        <span class="flex flex-wrap items-center gap-x-2 break-words">
                            {{ $row['label'] }}

                            @if ($row['isNSFW'] ?? false)
                                <x-staff.nsfw-badge />
                            @endif
                        </span>

                        @if (filled($row['detail'] ?? null))
                            <span @class(['text-xs text-secondary break-words', 'md:hidden' => !empty($columns) && ($row['isDetailRepeated'] ?? false)])>{{ $row['detail'] }}</span>
                        @endif
                    </span>

                    @foreach ($columns as $columnKey => $column)
                        @php
                            $cell = $row['cells'][$columnKey] ?? null;
                        @endphp

                        <span class="hidden {{ $widths[$columnKey] ?? 'w-28' }} shrink-0 text-sm text-right break-words md:block">
                            @if (is_bool($cell))
                                <span class="inline-flex justify-end w-full {{ $cell ? 'text-tint' : 'text-secondary opacity-40' }}">
                                    @svg($cell ? 'checkmark' : 'xmark', 'fill-current', ['width' => 12])
                                    <span class="sr-only">{{ $column }}: {{ $cell ? __('Yes') : __('No') }}</span>
                                </span>
                            @else
                                {{ $cell }}
                            @endif
                        </span>
                    @endforeach

                    <span class="flex justify-end w-3 shrink-0 text-secondary">
                        @svg('chevron_forward', 'fill-current', ['width' => 12])
                    </span>
                </a>
            </div>
        @empty
            <p class="pt-3 pb-3 pl-4 pr-4 text-sm text-secondary">{{ $emptyText }}</p>
        @endforelse
    </div>
</div>
