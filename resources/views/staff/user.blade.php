<x-base-layout>
    <x-slot:title>
        {{ __(':x Contributions', ['x' => $user->username]) }}
    </x-slot:title>

    <x-slot:description>
        {{ __(':x Contributions', ['x' => $user->username]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <x-slot:scripts>
        @include('profile.settings.partials.account-scripts')
    </x-slot:scripts>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="route('profile.details', $user)"
                :label="$user->username"
                :title="__('Contributions')"
            />

            <div class="flex flex-col gap-6">
                @can('administer')
                    <div class="xl:safe-area-inset">
                        <livewire:staff.user-account :user="$user" />
                    </div>
                @endcan

                @can('moderate')
                    <div class="xl:safe-area-inset">
                        <livewire:staff.user-timeout :user="$user" />
                    </div>
                @endcan

                <div class="xl:safe-area-inset">
                    <livewire:staff.contributor-tools :user="$user" />
                </div>

                @can('edit-catalog')
                    <livewire:profile.contributions-list :user="$user" />
                @endcan
            </div>
        </div>
    </main>
</x-base-layout>
