@props(['active' => null, 'standalone' => false, 'showsPane' => false])

@php
    $user = auth()->user();
    $defaultURL = route('profile.settings.display');
    $closeURL = route('home');
@endphp

<div
    class="fixed inset-0 z-[999] overflow-y-auto bg-primary {{ $standalone ? '' : 'hidden' }}"
    role="dialog"
    aria-modal="true"
    aria-label="{{ __('Settings') }}"
    data-settings-overlay
    data-view="{{ $showsPane ? 'pane' : 'list' }}"
    data-settings-default-url="{{ $defaultURL }}"
    data-settings-title="{{ __('Settings') }} — {{ config('app.name') }}"
    @if ($standalone)
        data-settings-standalone
    @else
        data-paginated-without-history
    @endif
>
    <x-settings.sidebar :user="$user" :active="$active" :close-url="$closeURL" :standalone="$standalone" />

    <div class="flex flex-col gap-4 pt-4 pb-6 pl-4 pr-4 xl:hidden {{ $showsPane ? 'hidden' : '' }}" data-settings-list>
        <header class="flex items-center gap-3">
            <x-settings.close-button :href="$closeURL" :standalone="$standalone" />

            <h2 class="text-2xl font-bold">{{ __('Settings') }}</h2>
        </header>

        <x-settings.list :user="$user" />
    </div>

    <div class="min-w-0 pb-6 transition-opacity duration-150 xl:block {{ $showsPane ? '' : 'hidden' }}" data-settings-pane>
        {{ $slot }}
    </div>
</div>
