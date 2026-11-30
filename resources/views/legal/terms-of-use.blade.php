<x-base-layout>
    <x-slot:title>
        {{ __('Terms of Use') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('These Terms and Conditions of Use (the "Terms of Use") apply to the :x web site located at :y, and all associated sites linked to :y by :x.', ['x' => config('app.name'), 'y' => config('app.domain')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Terms of Use') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('These Terms and Conditions of Use (the "Terms of Use") apply to the :x web site located at :y, and all associated sites linked to :y by :x.', ['x' => config('app.name'), 'y' => config('app.domain')]) }}" />
        <meta property="og:image" content="{{ asset('images/static/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ route('legal.terms-of-use') }}">
    </x-slot:meta>

    <x-slot:appArgument>
        legal/terms-of-use
    </x-slot:appArgument>

    <main>
        {{-- Header --}}
        <x-page-header :inline-title="__('Terms of Use')" />

        {{-- Content --}}
        <section class="pt-4 pb-6 pl-4 pr-4 xl:safe-area-inset">
            <article>
                <header class="text-center mt-16">
                    <h1 class="text-xl font-bold" data-page-header-title>{{ __('Terms of Use') }}</h1>
                </header>
            </article>

            <article>
                {!! $termsOfUse !!}
            </article>
        </section>
    </main>
</x-base-layout>
