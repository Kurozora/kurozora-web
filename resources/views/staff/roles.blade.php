<x-base-layout>
    <x-slot:title>
        {{ __('Roles') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('The roles of staff.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <x-slot:scripts>
        @include('profile.settings.partials.account-scripts')
    </x-slot:scripts>

    <main>
        <div class="pt-4 pb-6">
            <section class="mb-4 xl:safe-area-inset">
                <div class="flex flex-col gap-1 pl-4 pr-4">
                    <h1 class="text-2xl font-bold">{{ __('Roles') }}</h1>

                    <p class="text-sm text-secondary">{{ __('Roles lapse after 180 days without a staff action, and work only with a second factor.') }}</p>
                </div>
            </section>

            <div class="xl:safe-area-inset">
                <livewire:staff.roles-form />
            </div>
        </div>
    </main>
</x-base-layout>
