<div x-data="guestLibrary({{ Js::from(['kind' => $kind, 'status' => $status]) }})">
    @if ($isLoaded)
        @livewire($results, $parameters, key('results'))
    @else
        <div style="min-height: 100vh;" x-show="!isEmpty"></div>

        @if ($status !== null)
            <div x-cloak x-show="isEmpty">
                <x-library-empty-state :kind="$kind" is-local />
            </div>
        @endif
    @endif
</div>
