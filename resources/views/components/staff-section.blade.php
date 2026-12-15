<div data-section>
    <section class="pb-8">
        <x-section-nav class="pt-4 xl:safe-area-inset-scroll">
            <x-slot:title>
                {{ __('Staff') }}
            </x-slot:title>

            <x-slot:action>
                @if (auth()->user()?->isSuperAdmin())
                    <x-button data-section-refresh="{{ $refreshUrl }}">{{ __('Refresh') }}</x-button>
                @endif
                @if ($seeAllUrl)
                    <x-section-nav-link href="{{ $seeAllUrl }}">{{ __('See All') }}</x-section-nav-link>
                @endif
            </x-slot:action>
        </x-section-nav>

        <x-rows.person-lockup :media-staff="$mediaStaff" />
    </section>
</div>
