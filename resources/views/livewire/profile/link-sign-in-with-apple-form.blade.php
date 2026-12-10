<div class="xl:safe-area-inset">
    <div class="flex flex-col gap-2 pl-4 pr-4">
        <x-settings.section>
            <x-confirms-password class="block" wire:then="linkSignInWithApple">
                <x-settings.action-row wire:loading.attr="disabled">
                    {{ __('Sign in with Apple') }}
                </x-settings.action-row>
            </x-confirms-password>
        </x-settings.section>

        @if (session('siwaLinkError'))
            <p class="pl-4 pr-4 text-sm text-red-600">{{ session('siwaLinkError') }}</p>
        @endif

        <p class="pl-4 pr-4 text-sm text-secondary">{{ __(':x offers Sign in with Apple for users who want the extra peace of mind when it comes to security and privacy. Sign in with Apple is a convenient way to sign in to apps and sites while having more control over the information you share. :x is restricted to asking only for your name and email address, and Apple won’t track your app activity or build a profile of you.', ['x' => config('app.name')]) }}</p>
    </div>
</div>
