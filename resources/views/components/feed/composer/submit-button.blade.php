@props(['title'])

<x-button
    type="button"
    x-on:click="submit()"
    x-bind:disabled="!canSubmit"
    {{ $attributes }}
>
    <span data-composer-labels>
        <span x-bind:class="{ 'invisible': scheduledAt !== null || postCount > 1 }" x-text="repliesFromAnotherAccount ? {{ Js::from(__('Reply')) }} : (draftID === null ? {{ Js::from($title) }} : {{ Js::from(__('Post')) }})">{{ $title }}</span>
        <span class="invisible" x-bind:class="{ 'invisible': scheduledAt !== null || postCount === 1 }">{{ __('Post all') }}</span>
        <span class="invisible" x-bind:class="{ 'invisible': scheduledAt === null }">{{ __('Schedule') }}</span>
    </span>
</x-button>
