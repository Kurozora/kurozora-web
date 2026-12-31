<div data-section>
    <section id="#{{ $date->toDateString() }}" class="pb-8">
        <x-section-nav class="pt-4">
            <x-slot:title>
                {{ $date->format('l') . ' ' . $date->format('M d') . ' (' . $models->count() . ')' }}
            </x-slot:title>

            <x-slot:action>
                <x-spinner :wire-loading-enabled="false" data-section-spinner hidden />

                @if (auth()->user()?->isSuperAdmin())
                    <x-button data-section-refresh="{{ $refreshUrl }}">{{ __('Refresh') }}</x-button>
                @endif
            </x-slot:action>
        </x-section-nav>

        @switch($kind->value)
            @case(\App\Enums\ScheduleKind::Anime)
                <x-rows.small-lockup :animes="$models" :shows-schedule="true" :is-row="false" />
                @break
            @case(\App\Enums\ScheduleKind::Game)
                <x-rows.small-lockup :games="$models" :shows-schedule="true" :is-row="false" />
                @break
            @case(\App\Enums\ScheduleKind::Manga)
            @case(\App\Enums\ScheduleKind::Novel)
                <x-rows.small-lockup :mangas="$models" :shows-schedule="true" :is-row="false" />
                @break
            @case(\App\Enums\ScheduleKind::LiveAction)
                <x-rows.small-lockup :live-actions="$models" :shows-schedule="true" :is-row="false" />
                @break
        @endswitch
    </section>
</div>
