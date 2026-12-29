@php
    $statusClass = \App\Enums\UserLibraryStatus::class;
    $trackStyle = 'background-color: color-mix(in srgb, var(--primary-text-color) 15%, transparent);';
    $cardSectionStyle = 'flex: 1 1 22rem;';
@endphp

<div class="flex flex-col gap-6 xl:safe-area-inset">
    @if ($favorites->isNotEmpty())
        <section class="min-w-0">
            <x-section-nav>
                <x-slot:title>{{ $showsHighestRated ? __('Highest Rated') : __('Favorites') }}</x-slot:title>

                <x-slot:action>
                    <x-section-nav-link href="{{ $shelfUrl() }}">{{ __('See All') }}</x-section-nav-link>
                </x-slot:action>
            </x-section-nav>

            <x-user.title-shelf :titles="$favorites" />
        </section>
    @endif

    @if ($inCommon->isNotEmpty())
        <section class="min-w-0">
            <x-section-nav>
                <x-slot:title>{{ __('In Common') }}</x-slot:title>

                <x-slot:description>{{ $inCommonSummary }}</x-slot:description>

                <x-slot:action>
                    <x-section-nav-link class="whitespace-nowrap" href="{{ route('profile.in-common', $user) }}">{{ __('See All') }}</x-section-nav-link>
                </x-slot:action>
            </x-section-nav>

            <x-user.title-shelf :titles="$inCommon" />
        </section>
    @endif

    <div class="flex flex-wrap" style="gap: 1.5rem 0;">
        <section class="flex flex-col min-w-0" style="{{ $cardSectionStyle }}" x-data="{ kind: {{ $trackingKind }} }">
            <x-section-nav>
                <x-slot:title>{{ __('Tracking') }}</x-slot:title>
            </x-section-nav>

            <div class="flex-1 ml-4 mr-4 pt-4 pb-4 pl-4 pr-4 bg-secondary rounded-2xl">
                <x-segmented-control
                    :label="__('Tracking')"
                    :options="[
                        \App\Enums\UserLibraryKind::Anime => __('Anime'),
                        \App\Enums\UserLibraryKind::Manga => __('Manga'),
                        \App\Enums\UserLibraryKind::Game => __('Games'),
                    ]"
                    :selected="$trackingKind"
                    expression="kind"
                    x-on:click="kind = Number($event.target.dataset.segment ?? kind)"
                />

                <div class="grid">
                    @foreach ($tracking as $totalsKind => $totals)
                        <div
                            style="grid-area: 1 / 1;{{ $totalsKind === $trackingKind ? '' : ' visibility: hidden;' }}"
                            x-bind:style="{ visibility: kind === {{ $totalsKind }} ? 'visible' : 'hidden' }"
                        >
                            <dl class="flex mt-4 text-center">
                                @foreach ($figures($totalsKind) as $label => $figure)
                                    <div class="flex flex-1 flex-col-reverse">
                                        <dt class="text-sm text-secondary">{{ $label }}</dt>
                                        <dd class="text-2xl font-bold">{{ $figure }}</dd>
                                    </div>
                                @endforeach
                            </dl>

                            <div class="flex mt-3" style="gap: 2px; height: 10px;" aria-hidden="true">
                                @forelse ($totals['statuses'] as $status => $count)
                                    <span style="flex: {{ $count }}; min-width: 6px; border-radius: 3px; background-color: {{ $statusClass::colorValue($status) }};"></span>
                                @empty
                                    <span class="flex-1" style="border-radius: 3px; {{ $trackStyle }}"></span>
                                @endforelse
                            </div>

                            <div class="flex flex-wrap mt-3 text-sm" style="gap: 5px 14px;">
                                @foreach ($totals['statuses'] as $status => $count)
                                    <a class="inline-flex items-center gap-1 hover:underline" href="{{ $libraryUrl($totalsKind, $status) }}" wire:navigate>
                                        <span class="w-2 h-2 rounded-full" style="background-color: {{ $statusClass::colorValue($status) }};" aria-hidden="true"></span>
                                        <span>{{ __($statusClass::getKindDescription($totalsKind, $status)) }}</span>
                                        <span class="font-bold">{{ number_format($count) }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        @if ($inProgress->isNotEmpty())
            <section class="flex flex-col min-w-0" style="{{ $cardSectionStyle }}">
                <x-section-nav>
                    <x-slot:title>{{ __($statusClass::getKindDescription($inProgressKind, $statusClass::InProgress)) }}</x-slot:title>

                    <x-slot:action>
                        <x-section-nav-link href="{{ $inProgressUrl() }}">{{ __('See All') }}</x-section-nav-link>
                    </x-slot:action>
                </x-section-nav>

                <div class="flex flex-1 flex-col ml-4 mr-4 pt-1 pb-1 pl-4 pr-4 bg-secondary rounded-2xl">
                    @foreach ($inProgress as $title)
                        @if (!$loop->first)
                            <div class="border-t border-primary"></div>
                        @endif

                        <div class="relative flex gap-3 items-center min-w-0 pt-3 pb-3">
                            <x-lockups.media-poster :model="$title" :kind="$inProgressKind" :compact="true" />

                            <div class="flex-1 min-w-0">
                                <p class="font-semibold leading-tight line-clamp-2">{{ $title->title }}</p>
                                <p class="text-sm text-secondary">{{ $progress($title) }}</p>

                                @if ($progressPercentage($title) !== null)
                                    <div class="mt-1.5 h-1 rounded-full overflow-hidden" style="{{ $trackStyle }}">
                                        <div class="h-full bg-tint" style="width: {{ $progressPercentage($title) }}%;"></div>
                                    </div>
                                @endif
                            </div>

                            <x-catalog-link class="absolute top-0 left-0 w-full h-full" :model="$title" aria-label="{{ $title->title }}" />
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($achievements->isNotEmpty())
            <section class="min-w-0" style="{{ $cardSectionStyle }}">
                <x-section-nav>
                    <x-slot:title>{{ __('Achievements') }}</x-slot:title>

                    <x-slot:action>
                        <x-section-nav-link href="{{ route('profile.achievements', $user) }}">{{ __('See All') }}</x-section-nav-link>
                    </x-slot:action>
                </x-section-nav>

                <div class="flex pl-4 pr-4" style="max-width: 30rem;">
                    @foreach ($achievements as $achievement)
                        <x-achievement-badge :achievement="$achievement" />
                    @endforeach

                    @for ($spacer = $achievements->count(); $spacer < \App\Services\ProfileShowcaseService::MAXIMUM_ACHIEVEMENTS; $spacer++)
                        <div class="flex-1"></div>
                    @endfor
                </div>
            </section>
        @endif
    </div>
</div>
