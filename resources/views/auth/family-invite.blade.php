<x-app-layout>
    <x-slot:title>
        {{ __('Join :x’s Family', ['x' => $parent->username]) }}
    </x-slot:title>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <x-slot:header>
        {{ __(':x Account', ['x' => config('app.name')]) }}
    </x-slot:header>

    <section class="xl:safe-area-inset">
        <div class="flex flex-col justify-center w-screen h-full max-w-prose mx-auto pt-4 pb-6 pl-4 pr-4">
            <div class="flex flex-col items-center gap-2 mb-5 text-center">
                <x-profile-image-view class="w-24 h-24" :user="$parent" />

                <h1 class="text-2xl font-bold">{{ __('Join :x’s Family', ['x' => $parent->username]) }}</h1>

                @if ($refusal)
                    <p>{{ $refusal }}</p>
                @else
                    <p>{{ __(':x invited you to their family. They’ll be able to set your TV rating, language, time zone, and rating style, and disconnect you from the family.', ['x' => $parent->username]) }}</p>

                    @if ($parent->is_pro || $parent->is_subscribed)
                        <p>{{ __('You’ll have :x+ while you’re in their family.', ['x' => config('app.name')]) }}</p>
                    @endif
                @endif
            </div>

            @if ($refusal === null)
                <form class="flex flex-col items-center gap-2" method="POST" action="{{ request()->fullUrl() }}">
                    @csrf

                    <x-button type="submit">{{ __('Join Family') }}</x-button>
                </form>
            @endif

            <div class="mt-4 text-center">
                <a class="text-sm text-tint hover:underline" href="{{ route('home') }}" wire:navigate>{{ $refusal ? __('Done') : __('Not Now') }}</a>
            </div>
        </div>
    </section>
</x-app-layout>
