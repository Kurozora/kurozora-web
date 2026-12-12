<div data-section data-section-refresh-on="refresh-recently-watched-episodes" data-section-url="{{ $refreshUrl }}">
    @if ($episodes->count())
        <section id="recently-watched" class="pb-8 xl:safe-area-inset">
            <x-section-nav class="pt-4">
                <x-slot:title>
                    {{ __('Recently Watched') }}
                </x-slot:title>

                <x-slot:action>
                    <x-section-nav-link href="{{ route('journal.index') }}">{{ __('See All') }}</x-section-nav-link>
                </x-slot:action>
            </x-section-nav>

            <x-rows.episode-lockup :episodes="$episodes" :is-row="false" />
        </section>
    @endif
</div>
