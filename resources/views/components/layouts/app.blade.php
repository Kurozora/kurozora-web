<x-base-layout>
    <x-slot:title>
        {{ $title }}
    </x-slot:title>

    <x-slot:meta>
        {{ $meta ?? '' }}
    </x-slot:meta>

    <x-slot:styles>
        {{ $styles ?? '' }}
    </x-slot:styles>

    <!-- Page Heading -->
    <x-page-header :title="$header" />

    <!-- Page Content -->
    <main class="mx-auto opacity-0">
        {{ $slot }}
    </main>

    <script>
        (function() {
            let mainElement = document.querySelector("main:not([data-search-overlay])");
            mainElement.style.transition = "opacity 1s";
            mainElement.style.opacity = "1";
        })();
    </script>

    <x-slot:scripts>
        {{ $scripts ?? '' }}
    </x-slot:scripts>
</x-base-layout>
