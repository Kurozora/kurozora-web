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

            <section class="xl:safe-area-inset">
                <div class="flex flex-col gap-4 pl-4 pr-4">
                    <p class="pl-1 text-sm text-secondary">{{ __('Anime whose Episode Count doesn’t match the episodes their seasons have. Either the count or the episodes need a fix.') }}</p>

                    <x-staff.table :columns="['status' => __('Status'), 'count' => __('Episode Count'), 'live' => __('Episodes'), 'difference' => __('Difference')]" :rows="$rows" :empty-text="__('Every anime’s episode count matches its episodes.')" />

                    {{ $anime->links() }}
                </div>
            </section>
        </div>
    </main>
</x-base-layout>
