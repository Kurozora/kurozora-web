<div>
    @php
        $podiumUsers = $this->users->onFirstPage() ? $this->users->getCollection()->take(3)->values() : collect();
    @endphp

    @if ($this->users->isEmpty() && $this->users->onFirstPage())
        <x-empty-state image="empty_anime_library.webp" alt="No leaderboard yet" :heading="__('No Users')" :description="__('The leaderboard is empty. Check back later!')" />
    @else
        @if ($podiumUsers->count() === 3)
            <section class="mb-6 xl:safe-area-inset">
                <div class="flex items-end justify-center gap-4 sm:gap-8 pl-4 pr-4">
                    @php
                        $podiumOrder = [
                            ['user' => $podiumUsers[1], 'rank' => 2, 'imageClass' => 'w-24 h-24 sm:w-28 sm:h-28'],
                            ['user' => $podiumUsers[0], 'rank' => 1, 'imageClass' => 'w-32 h-32 sm:w-40 sm:h-40'],
                            ['user' => $podiumUsers[2], 'rank' => 3, 'imageClass' => 'w-20 h-20 sm:w-24 sm:h-24'],
                        ];
                    @endphp

                    @foreach ($podiumOrder as $tile)
                        @php
                            $podiumUser = $tile['user'];
                            $rank = $tile['rank'];
                        @endphp

                        <a
                            class="flex flex-col items-center text-center"
                            href="{{ route('profile.details', $podiumUser) }}"
                            wire:navigate
                            @if ($podiumUser->id === auth()->id()) data-own-rank @endif
                        >
                            <picture
                                class="relative shrink-0 {{ $tile['imageClass'] }} aspect-square rounded-full overflow-hidden"
                                style="{{ $podiumUser->getFirstMedia(\App\Enums\MediaCollection::Profile)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                            >
                                <img
                                    class="w-full h-full object-cover lazyload"
                                    data-sizes="auto"
                                    data-src="{{ $podiumUser->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) }}"
                                    alt="{{ $podiumUser->username }} Profile Image"
                                    title="{{ $podiumUser->username }}"
                                    width="{{ $podiumUser->getFirstMedia(\App\Enums\MediaCollection::Profile)?->custom_properties['width'] ?? 96 }}"
                                    height="{{ $podiumUser->getFirstMedia(\App\Enums\MediaCollection::Profile)?->custom_properties['height'] ?? 96 }}"
                                >

                                <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-full"></div>
                            </picture>

                            <p class="mt-2 font-bold">{{ '#' . $rank }}</p>

                            <p class="text-sm leading-tight line-clamp-2 max-w-32" title="{{ $podiumUser->username }}">{{ $podiumUser->username }}</p>

                            <p class="text-xs leading-tight text-secondary">{{ number_shorten($podiumUser->reputation_count, 0, true) }}</p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="xl:safe-area-inset">
            <div class="relative flex flex-wrap gap-4 justify-between pl-4 pr-4">
                @island(name: 'users')
                    @php
                        $isBelowPodium = $this->users->onFirstPage() && !$this->isLoadingPrevious;
                        $rowUsers = $isBelowPodium ? $this->users->getCollection()->slice(3) : $this->users->getCollection();
                        $rowStartRank = (($this->users->currentPage() - 1) * $this->users->perPage()) + ($isBelowPodium ? 4 : 1);
                    @endphp

                    @if ($this->startsList)
                        <x-load-previous :paginator="$this->users" island="users" />
                    @endif

                    @foreach ($rowUsers as $rowUser)
                        @php
                            $isOwnRow = $rowUser->id === auth()->id();
                        @endphp

                        <x-lockups.user-lockup
                            :user="$rowUser"
                            :is-row="false"
                            :show-follow-button="false"
                            :class="$isOwnRow ? 'rounded-lg bg-secondary' : null"
                            :style="$isOwnRow ? 'box-shadow: 0 0 0 0.5rem var(--bg-secondary-color);' : null"
                            :data-own-rank="$isOwnRow"
                        >
                            <x-slot:leadingAccessory>
                                <p class="font-semibold text-secondary">{{ '#' . number_format($rowStartRank + $loop->index) }}</p>
                            </x-slot:leadingAccessory>

                            <x-slot:subtitle>
                                {{ number_shorten($rowUser->reputation_count, 0, true) }}
                            </x-slot:subtitle>
                        </x-lockups.user-lockup>
                    @endforeach

                    @if ($this->endsList)
                        <x-load-more :paginator="$this->users" island="users" />
                    @endif
                @endisland

                <div class="w-64 md:w-80 grow"></div>
                <div class="w-64 md:w-80 grow"></div>
            </div>

            <div class="flex justify-center">
                <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
            </div>
        </section>
    @endif

    @if ($this->ownUser !== null)
        @php
            $ownRank = $this->ownRank;
        @endphp

        <div
            class="sticky bottom-0 z-20 mt-4 pt-2 pb-2 bg-blur backdrop-blur-sm border-t border-primary transition-opacity duration-300 xl:safe-area-inset"
            @if ($ownRank !== null) data-own-rank-bar @endif
        >
            <div class="flex pl-4 pr-4">
                <x-lockups.user-lockup
                    :user="$this->ownUser"
                    :is-row="false"
                    :show-follow-button="false"
                    :url="$ownRank !== null ? route('leaderboards.reputation', ['page' => (int) ceil($ownRank / $this::PER_PAGE)]) : route('home')"
                >
                    @if ($ownRank !== null)
                        <x-slot:leadingAccessory>
                            <p class="font-semibold text-secondary">{{ '#' . number_format($ownRank) }}</p>
                        </x-slot:leadingAccessory>
                    @endif

                    <x-slot:subtitle>
                        {{ $ownRank !== null ? number_shorten($this->ownUser->reputation_count, 0, true) : __('Track, rate and share to earn reputation.') }}
                    </x-slot:subtitle>

                    @if ($ownRank === null)
                        <x-slot:trailingAction>
                            <x-tinted-pill-button class="pointer-events-none" color="orange" tabindex="-1" aria-hidden="true">
                                {{ __('Get Started') }}
                            </x-tinted-pill-button>
                        </x-slot:trailingAction>
                    @endif
                </x-lockups.user-lockup>
            </div>
        </div>
    @endif
</div>
