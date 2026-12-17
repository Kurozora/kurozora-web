<x-base-layout>
    <x-slot:title>
        {{ __('Suggestions') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Values importers report for fields people changed.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link :url="route('staff.index')" :label="__('Staff')" :title="__('Suggestions')">
                <p class="text-sm text-secondary">{{ __('An importer reported a new value for a field people changed. Accepting applies the value and keeps the field locked against importers.') }}</p>
            </x-back-link>

            <section data-paginated="suggestions" data-paginated-refresh-on="suggestions-updated">
                @if ($contributions->isNotEmpty())
                    <div class="xl:safe-area-inset">
                        <div class="pl-4 pr-4">
                            @foreach ($contributions as $contribution)
                                <x-lockups.suggestion-lockup :contribution="$contribution" :formatter="$formatter" />
                            @endforeach
                        </div>

                        <div class="mt-4 pl-4 pr-4">
                            {{ $suggestions->links() }}
                        </div>
                    </div>
                @else
                    <x-empty-state :heading="__('No Suggestions')" :description="__('When an importer reports a new value for a field people changed, it shows up here.')" />
                @endif
            </section>
        </div>
    </main>
</x-base-layout>
