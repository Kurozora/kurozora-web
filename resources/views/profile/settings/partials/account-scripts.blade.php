@vite(['resources/js/passkeys.js', 'resources/js/identity-confirmation.js'])

@if (!empty(auth()->user()->siwa_id))
    @vite(['resources/js/apple-identity.js'])
@endif
