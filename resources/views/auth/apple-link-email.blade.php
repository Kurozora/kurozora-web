<x-app-layout>
    <x-slot:title>
        {{ __('Choose an Email Address') }}
    </x-slot:title>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <x-slot:header>
        {{ __(':x Account', ['x' => config('app.name')]) }}
    </x-slot:header>

    <section class="xl:safe-area-inset">
        <div class="flex flex-col justify-center w-screen h-full max-w-prose mx-auto pt-4 pb-6 pl-4 pr-4">
            <div class="text-center mb-5">
                <h1 class="text-2xl font-bold">{{ __('Choose an Email Address') }}</h1>
                <p>{{ __('Your Apple Account shares a different email address than your :x account. Which one do you want to keep?', ['x' => config('app.name')]) }}</p>
            </div>

            <form class="flex flex-col items-center gap-2" method="POST" action="{{ route('siwa.link.store') }}">
                @csrf

                <x-button :uppercase-enabled="false" type="submit" name="use_apple_email" value="1">{{ $appleEmail }}</x-button>

                <x-outlined-button :uppercase-enabled="false" type="submit" name="use_apple_email" value="0">{{ $currentEmail }}</x-outlined-button>
            </form>

            <div class="mt-4 text-center">
                <a class="text-sm text-tint hover:underline" href="{{ route('profile.settings.account') }}" wire:navigate>{{ __('Cancel') }}</a>
            </div>
        </div>
    </section>
</x-app-layout>
