<x-base-layout>
    <x-slot:title>
        {{ __('Staff') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('The tools staff use to look after Kurozora.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-page-header :title="__('Staff')" />

            <div class="flex flex-col gap-6 pl-4 pr-4 xl:safe-area-inset">
                @can('edit-catalog')
                    <x-settings.section :title="__('Catalog')">
                        <x-settings.row :href="route('staff.review')" :title="__('Review')" />
                        <x-settings.row :href="route('staff.suggestions.index')" :title="__('Suggestions')" :separated="true" />
                        <x-settings.row :href="route('staff.imports')" :title="__('Imports')" :separated="true" />
                        <x-settings.row :href="route('staff.episode-counts')" :title="__('Episode Counts')" :separated="true" />
                        <x-settings.row :href="route('staff.tv-ratings')" :title="__('TV Ratings')" :separated="true" />

                        @can('administer')
                            <x-settings.row :href="route('staff.deleted')" :title="__('Deleted Titles')" :separated="true" />
                        @endcan
                    </x-settings.section>
                @endcan

                @can('manage-roles')
                    <x-settings.section :title="__('People')">
                        <x-settings.row :href="route('staff.roles')" :title="__('Roles')" />
                    </x-settings.section>
                @endcan
            </div>
        </div>
    </main>
</x-base-layout>
