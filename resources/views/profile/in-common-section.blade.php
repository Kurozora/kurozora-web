<x-base-layout>
    <x-slot:title>
        {{ $section->title($user) }}
    </x-slot:title>

    <x-slot:meta>
        <meta name="robots" content="noindex">
        <link rel="canonical" href="{{ route('profile.in-common.section', [$user, $section->slug()]) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        users/{{ $user->id }}/in-common
    </x-slot:appArgument>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="route('profile.details', $user)"
                :label="$user->username"
                :title="__('In Common with :x', ['x' => $user->username])"
            />

            <div data-paginated="in-common">
                <nav class="xl:safe-area-inset" aria-label="{{ __('In Common') }}">
                    <div class="relative flex pl-4 pr-4 text-center whitespace-nowrap overflow-x-scroll no-scrollbar safe-area-inset-bleed">
                        @foreach (\App\Enums\InCommonSection::tabs() as $tab)
                            @php
                                $isSelected = $tab->is($section);
                            @endphp

                            <a
                                class="pl-4 pr-4 pb-2 border-b hover:border-tint {{ $isSelected ? 'border-tint' : 'border-primary' }}"
                                style="flex: 1 0 auto;"
                                href="{{ route('profile.in-common.section', [$user, $tab->slug(), ...array_filter(\Illuminate\Support\Arr::only($query, ['q', 'type']))]) }}"
                                @if ($isSelected) aria-current="page" x-data x-init="$el.parentElement.scrollLeft = $el.offsetLeft - parseFloat(getComputedStyle($el.parentElement).paddingLeft)" @endif
                                wire:navigate
                            >{{ $tab->tabTitle() }} <span class="text-secondary">{{ number_format($sectionCounts[$tab->value]) }}</span></a>
                        @endforeach
                    </div>
                </nav>

                <section class="mb-6 xl:safe-area-inset">
                    <x-search-bar
                        :criteria="$criteria"
                        :action="route('profile.in-common.section', [$user, $section->slug()])"
                        :hidden="['compare' => $comparison?->slug()]"
                        :placeholder="trans_choice('Search :x title|Search :x titles', $sectionCounts[$section->value], ['x' => number_format($sectionCounts[$section->value])])"
                        :has-letters="false"
                    >
                        <x-slot:rightBarButtonItems>
                            <x-square-link href="{{ route('profile.in-common.random', [$user, $section->slug()]) }}" title="{{ __('Random Title') }}" aria-label="{{ __('Random Title') }}" wire:navigate>
                                @svg('dice', 'fill-current', ['width' => '28'])
                            </x-square-link>
                        </x-slot:rightBarButtonItems>
                    </x-search-bar>

                    @if ($section->isNot(\App\Enums\InCommonSection::Discoveries))
                        <x-user.rating-balance :user="$user" :counts="$comparisonCounts" :selected="$comparison" />
                    @endif
                </section>

                <livewire:components.in-common-titles :user="$user" :section="$section->slug()" :query="$query" />
            </div>
        </div>
    </main>
</x-base-layout>
