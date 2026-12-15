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
        <div class="pt-4 pb-6">
            <section class="mb-4 xl:safe-area-inset">
                <div class="flex flex-col gap-1 pl-4 pr-4">
                    <h1 class="text-2xl font-bold">{{ __('Suggestions') }}</h1>

                    <p class="text-sm text-secondary">{{ __('An importer reported a new value for a field people changed. Accepting applies the value and keeps the field locked against importers.') }}</p>
                </div>
            </section>

            <section class="xl:safe-area-inset" data-paginated="suggestions" data-paginated-refresh-on="suggestions-updated">
                @if ($contributions->isNotEmpty())
                    <div class="pl-4 pr-4">
                        @foreach ($contributions as $contribution)
                            <x-lockups.suggestion-lockup :contribution="$contribution" :formatter="$formatter" />
                        @endforeach
                    </div>

                    <div class="mt-4 pl-4 pr-4">
                        {{ $suggestions->links() }}
                    </div>
                @else
                    <x-empty-state :heading="__('No Suggestions')" :description="__('When an importer reports a new value for a field people changed, it shows up here.')" />
                @endif
            </section>
        </div>
    </main>
</x-base-layout>
