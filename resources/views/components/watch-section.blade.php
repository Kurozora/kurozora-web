@props(['model'])

@if ($model->watch_links->isNotEmpty())
    <section id="watch" class="pb-8">
        <x-section-nav class="pt-4 xl:safe-area-inset-scroll">
            <x-slot:title>
                {{ __('Where to Watch') }}
            </x-slot:title>
        </x-section-nav>

        <div class="flex flex-nowrap gap-4 pl-4 pr-4 overflow-x-scroll no-scrollbar xl:safe-area-inset-scroll">
            @foreach ($model->watch_links as $watchLink)
                <x-lockups.watch-lockup :watch-link="$watchLink" />
            @endforeach
        </div>
    </section>
@endif
