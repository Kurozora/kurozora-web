<x-error-page code="401" :title="__('Unauthorized')" illustration="403">
    {{ __('You need to sign in to view this page.') }}

    <x-slot:action>
        <x-link-button href="{{ route('sign-in') }}">
            {{ __('Sign in') }}
        </x-link-button>
    </x-slot:action>
</x-error-page>
