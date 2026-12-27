@props(['isReply' => false, 'continuesThread' => false])

<x-button
    type="button"
    x-on:click="submit()"
    x-bind:disabled="!canSubmit"
    {{ $attributes }}
>
    @if ($isReply)
        {{ $continuesThread ? __('Post') : __('Reply') }}
    @else
        <span data-composer-labels>
            <span x-bind:class="{ 'invisible': scheduledAt !== null || postCount > 1 }">{{ __('Post') }}</span>
            <span class="invisible" x-bind:class="{ 'invisible': scheduledAt !== null || postCount === 1 }">{{ __('Post all') }}</span>
            <span class="invisible" x-bind:class="{ 'invisible': scheduledAt === null }">{{ __('Schedule') }}</span>
        </span>
    @endif
</x-button>
