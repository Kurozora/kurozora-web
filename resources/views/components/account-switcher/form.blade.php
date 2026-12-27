@props(['method' => 'POST'])

<form
    {{ $attributes }}
    method="{{ $method }}"
    onsubmit="this.elements.return_to.value = window.location.pathname + window.location.search"
>
    @if ($method !== 'GET')
        @csrf
    @endif

    <input type="hidden" name="return_to">

    {{ $slot }}
</form>
