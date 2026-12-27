@props(['removes' => true, 'adds' => true])

@if ($removes)
    <x-circle-button type="button" class="invisible shrink-0" title="{{ __('Remove post') }}" aria-label="{{ __('Remove post') }}" x-bind:class="{ 'invisible': postCount === 1 }" x-on:mousedown.prevent x-on:click="removePost()">
        @svg('trash', 'fill-current shrink-0', ['width' => '14'])
    </x-circle-button>
@endif

@if ($adds)
    <x-circle-button type="button" class="shrink-0" title="{{ __('Add another post') }}" aria-label="{{ __('Add another post') }}" x-bind:disabled="!canAddPost" x-on:mousedown.prevent x-on:click="addPost()">
        @svg('plus', 'fill-current shrink-0', ['width' => '14'])
    </x-circle-button>
@endif
