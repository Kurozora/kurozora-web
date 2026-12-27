@props(['mediaUrl', 'description'])

<x-picture>
    <img class="w-full" src="{{ $mediaUrl }}" alt="{{ $description }}">
</x-picture>
