<x-base-layout>
    <x-slot:title>
        {{ __('Episode Counts') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Anime whose episode count differs from the episodes on Kurozora.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link :url="route('staff.index')" :label="__('Staff')" :title="__('Episode Counts')" />

            <div class="flex flex-col gap-4 pl-4 pr-4 xl:safe-area-inset">
                <p class="pl-1 text-sm text-secondary">{{ __('Anime whose Episode Count doesn’t match the episodes their seasons have. Either the count or the episodes need a fix.') }}</p>

                <div class="flex flex-col bg-secondary rounded-xl overflow-hidden">
                    @forelse ($anime as $title)
                        @if (!$loop->first)
                            <x-settings.separator />
                        @endif

                        <a class="flex flex-wrap items-center gap-x-4 gap-y-1 pt-3 pb-3 pl-4 pr-4 text-sm hover:bg-tertiary" href="{{ route('anime.edit', $title) }}" wire:navigate>
                            <span class="flex flex-col flex-1 min-w-0">
                                <span class="font-semibold break-words">{{ $title->title }}</span>
                                <span class="text-secondary">{{ $title->status?->name ?? __('Unknown') }}</span>
                            </span>

                            <span class="text-secondary">{{ trans_choice('{1} Counts 1 episode|[2,*] Counts :count episodes', $title->episode_count) }}</span>
                            <span>{{ trans_choice('{1} Has 1 episode|[2,*] Has :count episodes', $title->live_episode_count) }}</span>
                        </a>
                    @empty
                        <p class="pt-3 pb-3 pl-4 pr-4 text-sm text-secondary">{{ __('Every anime’s episode count matches its episodes.') }}</p>
                    @endforelse
                </div>

                {{ $anime->links() }}
            </div>
        </div>
    </main>
</x-base-layout>
