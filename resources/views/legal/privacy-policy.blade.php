<x-base-layout>
    <x-slot:title>
        {{ __('Privacy Policy') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Your privacy is important to :x, so we have developed a Privacy Policy that covers how we collect, use, disclose, transfer, and store your personal information.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Privacy Policy') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Your privacy is important to :x, so we have developed a Privacy Policy that covers how we collect, use, disclose, transfer, and store your personal information.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/static/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ route('legal.privacy-policy') }}">
    </x-slot:meta>

    <x-slot:appArgument>
        legal/privacy-policy
    </x-slot:appArgument>

    <main>
        {{-- Header --}}
        <x-page-header :inline-title="__('Privacy Policy')" />

        {{-- Content --}}
        <section class="pt-4 pb-6 pl-4 pr-4 xl:safe-area-inset">
            <article>
                <header class="text-center mt-16">
                    <h1 class="text-xl font-bold" data-page-header-title>{{ __('Privacy Policy') }}</h1>
                </header>
            </article>

            @include('legal.partials.privacy-policy-content')
        </section>
    </main>
</x-base-layout>
