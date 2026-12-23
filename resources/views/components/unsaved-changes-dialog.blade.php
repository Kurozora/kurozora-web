<x-dialog-modal maxWidth="md" id="unsaved-changes">
    <x-slot:title>
        {{ __('Discard your changes?') }}
    </x-slot:title>

    <x-slot:content></x-slot:content>

    <x-slot:footer>
        <x-outlined-button x-on:click="show = false">{{ __('Keep Editing') }}</x-outlined-button>
        <x-danger-button class="ml-2" data-unsaved-changes-discard>{{ __('Discard') }}</x-danger-button>
    </x-slot:footer>
</x-dialog-modal>
