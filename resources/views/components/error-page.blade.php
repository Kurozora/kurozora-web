@props(['code', 'title', 'illustration'])

<x-error-layout>
    <x-slot:title>
        {{ $title }}
    </x-slot:title>

    <div class="md:flex min-h-screen">
        <div class="w-full md:w-1/2 flex items-center justify-center">
            <div class="max-w-md m-8">
                <div class="text-5xl md:text-9xl font-black">{{ $code }}</div>

                <div class="w-16 h-1 bg-tint my-3 md:my-6"></div>

                {{ $note ?? '' }}

                <p class="text-secondary text-2xl md:text-3xl font-light mb-8 leading-normal">{{ $slot }}</p>

                @if (isset($action))
                    {{ $action }}
                @else
                    <x-link-button href="{{ url('/') }}">
                        {{ __('Go Home?') }}
                    </x-link-button>
                @endif
            </div>
        </div>

        <div class="relative w-full md:flex md:min-h-screen md:w-1/2">
            <div class="aspect-square md:hidden"></div>

            <div style="background-image: url({{ asset('images/illustrations/' . $illustration . '.svg') }});"
                 class="absolute inset-0 bg-cover bg-no-repeat md:bg-left lg:bg-center">
            </div>
        </div>
    </div>
</x-error-layout>
