<x-base-layout>
    <x-slot:title>
        {{ $title }}
    </x-slot:title>

    <x-slot:description>
        {{ $description }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ $title }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ $description }}" />
        <meta property="og:type" content="website" />
        <meta name="robots" content="noindex" />
        <link rel="canonical" href="{{ url()->current() }}">
    </x-slot:meta>

    @if ($appArgument)
        <x-slot:appArgument>
            {{ $appArgument }}
        </x-slot:appArgument>
    @endif

    <main>
        <div class="pt-4 pb-6">
            <section class="mb-4 xl:safe-area-inset">
                <h1 class="pl-4 pr-4 text-2xl font-bold">{{ $title }}</h1>
            </section>

            <x-empty-state class="pl-4 pr-4" :icon="$icon" :heading="$heading" :description="$description">
                <x-link-button class="mt-4" :href="route('sign-in')" wire:navigate>
                    {{ __('Sign In') }}
                </x-link-button>
            </x-empty-state>
        </div>
    </main>
</x-base-layout>
