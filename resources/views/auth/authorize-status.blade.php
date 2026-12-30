@php
    $redirectURI = $status === 'finish' ? $client->redirect_uri : null;

    [$title, $description] = match (true) {
        $redirectURI !== null => [__('Opening :x…', ['x' => $client->name]), __('Once it opens, you’re signed in and can close this tab.')],
        $status === 'finish' => [__('Connecting…'), __('This only takes a moment. If nothing happens, open :x and sign in again.', ['x' => $client->name])],
        $status === 'done' => [__('You’re Connected'), __('You’re signed in to :x. You can close this tab.', ['x' => $client->name])],
        default => [__('Couldn’t Connect'), __('Open :x and sign in again.', ['x' => $client->name])],
    };
@endphp

<x-app-layout>
    <x-slot:title>
        {{ $title }}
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
                <x-app-icon size="96px" />

                <h1 class="text-2xl font-bold">{{ $title }}</h1>

                <p>{{ $description }}</p>
            </div>

            @if ($redirectURI !== null)
                <x-button
                    class="self-center w-52"
                    type="button"
                    x-data="{
                        open() {
                            window.location.assign({{ Js::from($redirectURI . '?') }} + window.location.hash.slice(1))
                        }
                    }"
                    x-init="window.location.hash && open()"
                    x-on:click="open()"
                >
                    {{ __('Open :x', ['x' => $client->name]) }}
                </x-button>
            @endif
        </div>
    </section>
</x-app-layout>
