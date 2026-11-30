<x-action-section>
    <x-slot:title>
        {{ __('Start using Sign in with Apple') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Sign in with Apple is the fast, easy way for you to sign in to :x using the Apple ID you already have.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:content>
        <div class="max-w-xl text-sm text-primary">
            <p>{{ __(':x offers Sign in with Apple for users who want the extra peace of mind when it comes to security and privacy. Sign in with Apple is a convenient way to sign in to apps and sites while having more control over the information you share. :x is restricted to asking only for your name and email address, and Apple won’t track your app activity or build a profile of you.', ['x' => config('app.name')]) }}</p>
        </div>

        @if (session('siwaLinkError'))
            <p class="mt-4 text-sm text-red-600">{{ session('siwaLinkError') }}</p>
        @endif

        <div class="mt-5">
            <x-confirms-password wire:then="linkSignInWithApple">
                <x-button type="button" wire:loading.attr="disabled">
                    {{ __('Sign in with Apple') }}
                </x-button>
            </x-confirms-password>
        </div>
    </x-slot:content>
</x-action-section>
