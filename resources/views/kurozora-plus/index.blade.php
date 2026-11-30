<x-base-layout>
    <x-slot:title>
        {{ __('Become a Subscriber') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Take your tracking to the next level with :x+. Get access to exclusive features like GIF profile images, premium app icons, customizable themes, and iCal reminders to never miss an episode. Upgrade to :x+ and get the ultimate experience.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Become a Subscriber') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Take your tracking to the next level with :x+. Get access to exclusive features like GIF profile images, premium app icons, customizable themes, and iCal reminders to never miss an episode. Upgrade to :x+ and get the ultimate experience.', ['x' => config('app.name')]) }}" />
        <link rel="canonical" href="{{ route('kurozora-plus') }}">
    </x-slot:meta>

    <x-slot:appArgument>
        kurozora-plus
    </x-slot:appArgument>

    <main>
        @include('kurozora-plus.partials.content')
    </main>
</x-base-layout>
