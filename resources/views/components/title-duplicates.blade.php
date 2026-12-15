@props(['duplicates'])

<p {{ $attributes->merge(['class' => 'text-sm text-secondary']) }}>
    {{ __('Duplicate of') }}
    @foreach ($duplicates as $duplicate)
        @php
            $keeper = $duplicate->keeper;
            $keeperURL = match (true) {
                $keeper === null, $keeper->trashed() => null,
                $keeper instanceof \App\Models\Season => route('seasons.episodes', $keeper),
                $keeper instanceof \App\Models\Episode => route('episodes.details', $keeper),
                default => route('anime.details', $keeper),
            };
        @endphp

        @if ($keeper === null)
            {{ __('Unknown Title') }}@if (!$loop->last),@endif
        @elseif ($keeperURL === null)
            {{ $keeper->title }}@if (!$loop->last),@endif
        @else
            <x-simple-link href="{{ $keeperURL }}" wire:navigate>{{ $keeper->title }}</x-simple-link>@if (!$loop->last),@endif
        @endif
    @endforeach
</p>
