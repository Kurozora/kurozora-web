<x-base-layout>
    <x-slot:title>
        {{ __('Review Changes') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Review changes other people suggested to the catalog.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-page-header :title="__('Review Changes')">
                <p class="text-sm text-secondary">{{ __('Changes go live or are rejected once enough reviewers agree.') }} <x-simple-link class="no-external-icon" href="{{ route('kb.contributing') }}#community-review" wire:navigate>{{ __('How review works') }}</x-simple-link></p>
            </x-page-header>

            <livewire:contributions.community-review-queue />
        </div>
    </main>
</x-base-layout>
