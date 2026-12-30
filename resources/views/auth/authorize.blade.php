<x-app-layout>
    <x-slot:title>
        {{ __('Sign In to :x', ['x' => $client->name]) }}
    </x-slot:title>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <x-slot:header>
        {{ __(':x Account', ['x' => config('app.name')]) }}
    </x-slot:header>

    <x-slot:scripts>
        @auth
            @vite(['resources/js/passkeys.js', 'resources/js/identity-confirmation.js', 'resources/js/apple-identity.js'])
        @endauth
    </x-slot:scripts>

    <section class="xl:safe-area-inset">
        <div class="flex flex-col justify-center w-screen h-full max-w-prose mx-auto pt-4 pb-6 pl-4 pr-4">
            <div class="flex flex-col items-center gap-2 mb-5 text-center">
                <x-app-icon size="96px" />

                <h1 class="text-2xl font-bold">{{ __('Sign In to :x', ['x' => $client->name]) }}</h1>

                @auth
                    <p>{{ __(':x will be able to use your account, including tracking what you watch, updating your library, and posting as you.', ['x' => $client->name]) }}</p>
                @else
                    <p>{{ __('Sign in to use your account with :x, or create one if you’re new.', ['x' => $client->name]) }}</p>
                @endauth
            </div>

            @auth
                <livewire:profile.authorize-client-form :client="$client" :code-challenge="$codeChallenge" />
            @else
                <div class="flex flex-col items-center gap-2">
                    <x-link-button class="w-52" href="{{ route('sign-in') }}" wire:navigate>{{ __('Sign In') }}</x-link-button>

                    <x-link-button class="w-52" href="{{ route('sign-up') }}" wire:navigate>{{ __('Create Account') }}</x-link-button>
                </div>
            @endauth

            <div class="mt-4 text-center">
                <a class="text-sm text-tint hover:underline" href="{{ route('home') }}" wire:navigate>{{ __('Not Now') }}</a>
            </div>
        </div>
    </section>
</x-app-layout>
