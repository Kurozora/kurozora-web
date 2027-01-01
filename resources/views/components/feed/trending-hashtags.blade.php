@props(['hashtags'])

@if ($hashtags !== [])
    <section class="mt-4 pt-4 pb-4 border-t border-primary" aria-label="{{ __('Trending') }}">
        <h2 class="pl-4 pr-4 text-sm font-semibold">{{ __('Trending') }}</h2>

        <ul class="flex gap-4 m-0 mt-2 pl-4 pr-4 whitespace-nowrap overflow-x-scroll no-scrollbar safe-area-inset-bleed">
            @foreach ($hashtags as $hashtag)
                <li>
                    <a class="block" href="{{ route('feed.tags', $hashtag['name']) }}" wire:navigate>
                        <p class="font-semibold text-tint">{{ '#' . $hashtag['name'] }}</p>
                        <p class="text-xs text-secondary">{{ trans_choice('{1} :x post|[2,*] :x posts', $hashtag['count'], ['x' => $hashtag['count']]) }}</p>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
