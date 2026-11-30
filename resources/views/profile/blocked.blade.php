@php
    $blockedAccountsDescription = __('When you block someone, they will be able to see your public messages, but will no longer be able to engage with them. They will also not be able to follow or message you, and you will not see notifications from them.');
@endphp

<x-base-layout>
    <x-slot:title>
        {{ __('Blocked Accounts') }}
    </x-slot:title>

    <x-slot:description>
        {{ $blockedAccountsDescription }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <x-slot:appArgument>
        users/{{ $user->id }}/blocked
    </x-slot:appArgument>

    <main>
        <div class="pt-4 pb-6">
            <section class="mb-4 xl:safe-area-inset">
                <div>
                    <div class="flex flex-col gap-2 pl-4 pr-4">
                        <h1 class="text-2xl font-bold">{{ __('Blocked Accounts') }}</h1>
                        <p class="text-sm text-secondary">{{ $blockedAccountsDescription }}</p>
                    </div>
                </div>
            </section>

            @include('profile.blocked.partials.content')
        </div>
    </main>
</x-base-layout>
