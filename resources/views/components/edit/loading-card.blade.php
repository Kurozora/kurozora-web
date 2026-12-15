@props(['title'])

<div>
    <h2 class="mb-3 pl-1 text-lg font-bold">{{ $title }}</h2>

    <div class="flex items-center justify-center min-h-48 bg-secondary text-sm text-secondary rounded-xl">
        {{ __('Loading') }}
    </div>
</div>
