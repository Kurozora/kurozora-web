<div x-data="guestLibrary({{ $kind }})">
    @if ($isLoaded)
        @livewire($results, $parameters, key('results'))
    @else
        <div style="min-height: 100vh;"></div>
    @endif
</div>
