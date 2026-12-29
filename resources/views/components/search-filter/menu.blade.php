@props(['name', 'filter'])

@php
    $selected = $filter['selected'];
    $options = collect($filter['options']);
    $suggested = $options->only($filter['suggested'] ?? []);
@endphp

<div data-filter-menu data-filter-name="{{ $name }}[]">
    <x-dropdown :id="'search-filter-' . str($name)->slug()" width="64" max-height="20rem" :auto-placement="true">
        <x-slot:trigger>
            <button
                class="relative flex flex-col items-center justify-center w-full min-h-11 pt-3 pb-3 text-center rounded-full cursor-pointer transition duration-150 ease-in-out bg-secondary hover:bg-tertiary"
                style="padding-left: 2.5rem; padding-right: 2.5rem;"
                type="button"
                aria-haspopup="menu"
                data-filter-menu-button
            >
                <span class="max-w-full font-semibold truncate" data-filter-menu-title>{{ $filter['title'] }}</span>

                <span class="flex gap-1 max-w-full text-xs text-secondary" data-filter-menu-detail>
                    <span class="min-w-0 truncate" data-filter-menu-value="{{ __('Any') }}">{{ __('Any') }}</span>
                    <span class="shrink-0" data-filter-menu-count></span>
                </span>

                <span class="absolute flex items-center" style="top: 0; bottom: 0; inset-inline-end: 1rem;">
                    @svg('chevron_up_chevron_down', 'fill-current', ['width' => 16])
                </span>
            </button>
        </x-slot:trigger>

        <x-slot:content>
            <div class="p-1" role="menu" aria-label="{{ $filter['title'] }}" data-keeps-menu-open>
                @foreach ([$suggested, $options->diffKeys($suggested)] as $group)
                    @if (!$loop->first && $suggested->isNotEmpty())
                        <x-hr class="my-1" />
                    @endif

                    @foreach ($group as $value => $label)
                        @php
                            $isSelected = in_array($value, $selected['include'] ?? [], true);
                            $isExcluded = in_array($value, $selected['exclude'] ?? [], true);
                        @endphp

                        <x-menu.item
                            role="menuitemcheckbox"
                            :aria-checked="$isSelected ? 'true' : 'false'"
                            :aria-label="$isExcluded ? __('Exclude :x', ['x' => $label]) : null"
                            :data-filter-option="$value"
                            :data-applied="$isSelected ? 'included' : ($isExcluded ? 'excluded' : '')"
                            :data-selected="$isSelected"
                            :data-excluded="$isExcluded"
                        >
                            <span class="flex items-center gap-2">
                                <span class="relative w-3 h-3 shrink-0">
                                    <span class="absolute inset-0 flex items-center justify-center {{ $isSelected ? '' : 'invisible' }}" data-filter-mark="included">
                                        @svg('checkmark', 'fill-current', ['width' => 12])
                                    </span>
                                    <span class="absolute inset-0 flex items-center justify-center {{ $isExcluded ? '' : 'invisible' }}" data-filter-mark="excluded">
                                        @svg('xmark', 'fill-current', ['width' => 10])
                                    </span>
                                </span>
                                <span data-filter-title>{{ $label }}</span>
                            </span>
                        </x-menu.item>
                    @endforeach
                @endforeach
            </div>
        </x-slot:content>
    </x-dropdown>
</div>
