@props(['title'])

<span class="flex items-center justify-between gap-4">
    <span>{{ $title }}</span>

    <x-circle-button type="button" color="transparent" :title="__('Close')" x-on:click="$dispatch('close')">
        @svg('xmark', 'fill-current', ['width' => 16])
    </x-circle-button>
</span>
