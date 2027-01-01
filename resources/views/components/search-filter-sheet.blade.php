@props(['criteria'])

@php
    $rowTypes = ['range', 'select', 'date', 'rating', 'string', 'double', 'day'];
    [$rows, $sections] = collect($criteria->filter)->reject(fn (array $filter) => isset($filter['options']) && count($filter['options']) === 0)->partition(fn (array $filter) => in_array($filter['type'], $rowTypes, true));
@endphp

<span x-data>
    <x-square-button data-search-filters-open data-needs-connection x-on:click="$dispatch('open-modal', { id: 'search-filters' })" title="{{ __('Filters') }}" aria-label="{{ __('Filters') }}">
        @if ($criteria->isFiltering())
            @svg('line_3_horizontal_decrease_circle_fill', 'fill-current', ['width' => '28'])
        @else
            @svg('line_3_horizontal_decrease_circle', 'fill-current', ['width' => '28'])
        @endif
    </x-square-button>

    <x-dialog-modal id="search-filters" :is-popover="true" data-search-filters data-exclude-label="{{ __('Exclude :x') }}">
        <x-slot:title>
            {{ __('Filters') }}
        </x-slot:title>

        <x-slot:leadingItems>
            <span class="sm:hidden">
                <x-circle-button type="button" size="lg" title="{{ __('Close') }}" aria-label="{{ __('Close') }}" x-on:click="$dispatch('close-modal', { id: 'search-filters' })">
                    @svg('xmark', 'fill-current', ['width' => 12])
                </x-circle-button>
            </span>

            <button class="inline-flex items-center justify-center w-9 h-9 bg-secondary text-tint rounded-full shadow-md transition ease-in-out duration-150 hover:bg-tertiary disabled:opacity-50 disabled:cursor-default" type="button" title="{{ __('Reset') }}" aria-label="{{ __('Reset') }}" @disabled(!$criteria->isFiltering()) data-search-filters-reset>
                @svg('arrow_clockwise', 'fill-current', ['width' => 16, 'style' => 'transform: scaleX(-1);'])
            </button>
        </x-slot:leadingItems>

        <x-slot:trailingItems>
            <x-circle-button type="button" size="lg" title="{{ __('Apply') }}" aria-label="{{ __('Apply') }}" data-search-filters-apply>
                @svg('checkmark', 'fill-current', ['width' => 16])
            </x-circle-button>
        </x-slot:trailingItems>

        <x-slot:content>
            <div class="flex flex-col gap-6 pb-6">
                @if ($sections->contains('type', 'duration'))
                    <svg class="hidden" aria-hidden="true">
                        <symbol id="search-filter-clock-face" viewBox="0 0 96 96">
                            @foreach (range(0, 345, 15) as $angle)
                                <path d="M48 5.050v5.300" stroke="currentColor" stroke-width="2.400" stroke-linecap="round" transform="rotate({{ $angle }} 48 48)" />
                            @endforeach
                        </symbol>
                    </svg>
                @endif

                @foreach ($sections->groupBy(fn (array $filter, string $key) => $filter['section'] ?? $key, true) as $filters)
                    @php
                        $key = $filters->keys()->first();
                        $filter = $filters->first();
                        $selected = $filter['selected'];
                    @endphp

                    @isset($filter['section'])
                        <section class="flex flex-col gap-3">
                            <h3 class="pl-4 pr-4 text-xl font-bold">{{ $filter['section'] }}</h3>

                            <div class="grid gap-4 pl-4 pr-4" style="grid-template-columns: repeat(2, minmax(0, 1fr));">
                                @foreach ($filters as $menuKey => $menuFilter)
                                    <x-search-filter.menu :name="'filter[' . $menuKey . ']'" :filter="$menuFilter" />
                                @endforeach
                            </div>
                        </section>
                        @continue
                    @endisset

                    <section class="flex flex-col gap-3">
                        <h3 class="pl-4 pr-4 text-xl font-bold">{{ $filter['title'] }}</h3>

                        @switch($filter['type'])
                            @case('duration')
                                <div class="flex gap-3 pl-4 pr-4 overflow-x-scroll no-scrollbar" data-filter-name="filter[{{ $key }}]" data-filter-single>
                                    @foreach ($filter['options'] as $seconds)
                                        @php
                                            [$amount, $unit] = \App\Support\FilterOptions::durationParts($seconds);
                                        @endphp

                                        <x-search-filter.option variant="clock" :value="$seconds" :state="$selected === (string) $seconds ? 'included' : null" aria-label="{{ __('Under :x', ['x' => $amount . ' ' . $unit]) }}">
                                            {{ $amount }}

                                            <x-slot:detail>{{ $unit }}</x-slot:detail>
                                        </x-search-filter.option>
                                    @endforeach
                                </div>
                                @break
                            @case('bool')
                                <div class="grid gap-4 pl-4 pr-4" style="grid-template-columns: repeat(2, minmax(0, 1fr));" data-filter-name="filter[{{ $key }}]" data-filter-single>
                                    @foreach ($filter['options'] as $optionKey => $option)
                                        @php
                                            $value = (string) (int) ($optionKey === 0);
                                        @endphp

                                        <x-search-filter.option :value="$value" :state="$selected === $value ? 'included' : null">{{ $option }}</x-search-filter.option>
                                    @endforeach
                                </div>
                                @break
                            @default
                                <div class="grid gap-4 pl-4 pr-4" style="grid-template-columns: repeat(2, minmax(0, 1fr));" data-filter-name="filter[{{ $key }}][]">
                                    @foreach ($filter['options'] as $value => $option)
                                        @php
                                            $state = match (true) {
                                                in_array((string) $value, $selected['include'] ?? [], true) => 'included',
                                                in_array((string) $value, $selected['exclude'] ?? [], true) => 'excluded',
                                                default => null,
                                            };
                                            $label = __($option);
                                        @endphp

                                        <x-search-filter.option :value="$value" :state="$state" :aria-label="$state === 'excluded' ? __('Exclude :x', ['x' => $label]) : null">
                                            {{ $label }}

                                            @isset($filter['subtitles'])
                                                <x-slot:detail>{{ $filter['subtitles'][$value] }}</x-slot:detail>
                                            @endisset
                                        </x-search-filter.option>
                                    @endforeach
                                </div>
                        @endswitch
                    </section>
                @endforeach

                @if ($rows->isNotEmpty())
                    <section class="flex flex-col gap-3 pl-4 pr-4">
                        <h3 class="text-xl font-bold">{{ __('Information') }}</h3>

                        <div class="flex flex-col bg-secondary rounded-xl overflow-hidden">
                            @foreach ($rows as $key => $filter)
                                @if (!$loop->first)
                                    <x-settings.separator />
                                @endif

                                <x-search-filter.row :name="'filter[' . $key . ']'" :filter="$filter" />
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        </x-slot:content>
    </x-dialog-modal>
</span>
