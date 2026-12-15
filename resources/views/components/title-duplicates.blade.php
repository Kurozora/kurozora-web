@props(['duplicates'])

<p {{ $attributes->merge(['class' => 'text-sm text-secondary']) }}>
    {{ __('Duplicate of') }}
    @foreach ($duplicates as $duplicate)
        @if ($duplicate->keeper === null)
            {{ __('Unknown Title') }}@if (!$loop->last),@endif
        @elseif ($duplicate->keeper->trashed())
            {{ $duplicate->keeper->title }}@if (!$loop->last),@endif
        @else
            <x-simple-link href="{{ route('anime.details', $duplicate->keeper) }}" wire:navigate>{{ $duplicate->keeper->title }}</x-simple-link>@if (!$loop->last),@endif
        @endif
    @endforeach
</p>
