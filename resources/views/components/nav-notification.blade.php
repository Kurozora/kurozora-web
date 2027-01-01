@php
    $hasUnreadNotifications = auth()->check() && auth()->user()->hasUnreadNotifications();
@endphp

<a
    class="relative inline-flex h-8 w-8 items-center justify-center text-secondary cursor-pointer transition duration-150 ease-in-out hover:text-primary focus:text-primary"
    href="{{ route('notifications.index') }}"
    wire:navigate
    aria-label="{{ __('Notifications') }}"
    title="{{ __('Notifications') }}"
    data-needs-connection
    @auth data-nav-notification="{{ auth()->id() }}" data-release-reminders-ask @endauth
>
    <span
        class="absolute bg-tint aspect-square rounded-full z-1"
        style="top: 0.45rem; right: 0.45rem; width: 0.40rem;"
        data-nav-notification-badge
        @if (!$hasUnreadNotifications) hidden @endif
    ></span>

    @svg('app_badge', 'fill-current', ['width' => '18'])
</a>
