<div class="xl:safe-area-inset">
    @forelse ($this->groups as $group)
        <section class="pb-6">
            @if ($group['heading'])
                <x-section-nav class="pt-4">
                    <x-slot:title>
                        {{ $group['heading'] }}
                    </x-slot:title>

                    @if ($group['url'])
                        <x-slot:action>
                            <x-section-nav-link href="{{ $group['url'] }}">{{ __('See Volume') }}</x-section-nav-link>
                        </x-slot:action>
                    @endif
                </x-section-nav>
            @endif

            <ol class="flex flex-col pl-4 pr-4">
                @foreach ($group['chapters'] as $chapter)
                    @php
                        $isRead = $this->reading->hasReadChapter($chapter);
                    @endphp

                    <li id="chapter-{{ $chapter->public_id }}" class="flex items-center justify-between gap-4 pt-3 pb-3 border-b border-primary scroll-mt-24" wire:key="chapter-{{ $chapter->id }}">
                        <div class="min-w-0">
                            @php
                                $page = $this->reading->chapterPage($chapter);
                                $details = array_filter([
                                    filled($chapter->title) ? $chapter->label : null,
                                    $chapter->published_at?->toFormattedDateString(),
                                    $page !== null
                                        ? ($chapter->page_count ? __('Page :x / :y', ['x' => $page, 'y' => $chapter->page_count]) : __('Page :x', ['x' => $page]))
                                        : ($chapter->page_count ? trans_choice('{1} :count page|[2,*] :count pages', $chapter->page_count) : null),
                                ]);
                            @endphp

                            <p class="leading-tight line-clamp-2">{{ $chapter->display_title }}</p>

                            @if (!empty($details))
                                <p class="text-xs opacity-75">{{ implode(' · ', $details) }}</p>
                            @endif

                            @if (filled($chapter->synopsis))
                                <p class="mt-1 text-sm text-secondary line-clamp-2" title="{{ $chapter->synopsis }}">{{ $chapter->synopsis }}</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-4 shrink-0">
                            @can('contribute')
                                <x-simple-link class="text-xs" href="{{ route('chapters.edit', $chapter) }}" wire:navigate>{{ __('Edit') }}</x-simple-link>
                            @endcan

                            @auth
                                <x-manga-read-button event="manga-chapter-read" :id="$chapter->id" :is-read="$isRead" />

                                <x-dropdown align="right" width="48" :auto-placement="true">
                                    <x-slot:trigger>
                                        <x-circle-button :title="__('More')">
                                            @svg('ellipsis', 'fill-current', ['width' => '20'])
                                        </x-circle-button>
                                    </x-slot:trigger>

                                    <x-slot:content>
                                        <button class="block w-full pl-4 pr-4 pt-2 pb-2 text-sm text-left hover:bg-tertiary" type="button" x-on:click="open = false; window.Livewire.dispatch('manga-chapters-read-through', { id: {{ $chapter->id }}, read: true })">{{ __('Mark as Read Up to Here') }}</button>

                                        @if ($isRead)
                                            <button class="block w-full pl-4 pr-4 pt-2 pb-2 text-sm text-left hover:bg-tertiary" type="button" x-on:click="open = false; window.Livewire.dispatch('manga-chapter-read-again', { id: {{ $chapter->id }} })">{{ __('Read Again') }}</button>
                                        @endif

                                        <form class="flex items-center gap-2 pl-4 pr-4 pt-2 pb-2" x-data="{ page: {{ Js::from($page) }} }" x-on:submit.prevent="open = false; window.Livewire.dispatch('manga-chapter-page', { id: {{ $chapter->id }}, page: Number(page) || 0 })">
                                            <label class="text-sm whitespace-nowrap" for="chapter-page-{{ $chapter->id }}">{{ __('On page') }}</label>
                                            <x-input class="w-20" id="chapter-page-{{ $chapter->id }}" type="number" min="0" :max="$chapter->page_count" x-model="page" />
                                        </form>

                                        <button class="block w-full pl-4 pr-4 pt-2 pb-2 text-sm text-left text-red-500 hover:bg-tertiary" type="button" x-on:click="open = false; window.Livewire.dispatch('manga-chapters-read-through', { id: {{ $chapter->id }}, read: false })">{{ __('Mark as Unread Up to Here') }}</button>
                                    </x-slot:content>
                                </x-dropdown>
                            @endauth
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    @empty
        <section class="flex flex-col items-center mt-4 text-center">
            <p class="font-bold">{{ __('No Chapters Yet') }}</p>
            <p class="text-sm text-secondary">{{ __('Chapters added to the catalog show up here.') }}</p>
        </section>
    @endforelse
</div>
