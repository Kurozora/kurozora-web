<x-base-layout>
    <x-slot:title>
        {!! $pageTitle !!}
    </x-slot:title>

    <x-slot:description>
        {{ $pageTitle }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="$parent->schemaUrl()"
                :label="$parent->title"
                :title="__('History')"
            />

            @if ($contributions->count())
                <section class="xl:safe-area-inset" data-paginated="history" data-paginated-refresh-on="history-updated">
                    <div class="pl-4 pr-4">
                        @foreach ($contributions as $contribution)
                            <x-lockups.contribution-lockup :contribution="$contribution" :formatter="$formatter" :can-revert="true" />
                        @endforeach
                    </div>

                    <div class="mt-4 pl-4 pr-4">
                        {{ $contributions->links() }}
                    </div>
                </section>

                <x-contribution-revert-modal />
            @else
                <x-empty-state :heading="__('No History')" :description="__('Changes to this title show up here.')" />
            @endif
        </div>
    </main>
</x-base-layout>
