@props(['title' => __('Remove')])

<x-circle-button type="button" color="glass" :title="$title" :aria-label="$title" {{ $attributes->merge(['class' => 'absolute top-0 right-0 mt-2 mr-2']) }}>
    @svg('xmark', 'fill-current', ['width' => '20', 'aria-hidden' => 'true'])
</x-circle-button>
