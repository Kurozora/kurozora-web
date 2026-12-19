<x-settings-layout active="contributions" :page-title="__('Contributions')" header-image="checkmark.seal" :header-description="__('Keep the catalog accurate by suggesting changes and reviewing what others suggest.')">
    <div class="xl:safe-area-inset">
        <div class="flex flex-col gap-6 pl-4 pr-4">
            @if (auth()->user()->can('contribute') || (auth()->user()->can('review-contributions') && auth()->user()->cannot('edit-catalog')))
                <x-settings.section>
                    @can('contribute')
                        <x-settings.row :href="route('profile.settings.contributions.yours')" :title="__('Your Contributions')" />
                    @endcan

                    @if (auth()->user()->can('review-contributions') && auth()->user()->cannot('edit-catalog'))
                        <x-settings.row :href="route('contributions.review')" :title="__('Review Changes')" :separated="auth()->user()->can('contribute')" />
                    @endif
                </x-settings.section>
            @endif

            @can('use-staff-tools')
                <x-settings.section :title="__('Staff')">
                    @can('edit-catalog')
                        <x-settings.row :href="route('staff.review')" :title="__('Review')" />

                        <x-settings.row :href="route('staff.suggestions.index')" :title="__('Suggestions')" :separated="true" />
                    @endcan

                    @can('moderate')
                        <x-settings.row :href="route('staff.reports')" :title="__('Reported Content')" :separated="auth()->user()->can('edit-catalog')" />
                    @endcan

                    @can('administer')
                        <x-settings.row :href="route('staff.deleted')" :title="__('Deleted Titles')" :separated="true" />
                    @endcan

                    @can('manage-roles')
                        <x-settings.row :href="route('staff.roles')" :title="__('Roles')" :separated="true" />
                    @endcan

                    <x-settings.row :href="route('staff.index')" :title="__('All Tools')" :separated="true" />
                </x-settings.section>
            @endcan
        </div>
    </div>
</x-settings-layout>
