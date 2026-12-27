@props(['isReply' => false])

<x-button
    type="button"
    x-on:click="submit()"
    x-bind:disabled="!canSubmit"
    {{ $attributes }}
>
    @if ($isReply)
        {{ __('Reply') }}
    @else
        <span data-composer-labels>
            <span x-bind:class="{ 'invisible': scheduledAt !== null }">{{ __('Post') }}</span>
            <span class="invisible" x-bind:class="{ 'invisible': scheduledAt === null }">{{ __('Schedule') }}</span>
        </span>
    @endif
</x-button>
