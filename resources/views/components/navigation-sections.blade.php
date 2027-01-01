@props(['user' => null, 'hasUnreadNotifications' => false])

<div {{ $attributes }} data-sidebar-sections>
    <section class="mt-4">
        <x-sidebar.explore :user="$user" />
    </section>

    <x-sidebar.library class="mt-4" :user="$user" />

    <section class="mt-4">
        <x-sidebar.row :title="__('Feed')" icon="person_crop_circle" :href="route('feed.index')" :active="request()->routeIs('feed.index')" />

        <x-sidebar.row :title="__('Notifications')" icon="app_badge" :href="route('notifications.index')" :active="request()->routeIs('notifications.index')" :data-release-reminders-ask="$user !== null">
            <span class="ml-auto bg-tint aspect-square rounded-full" style="width: 0.40rem;" data-nav-notification-badge @if (!$hasUnreadNotifications) hidden @endif></span>
        </x-sidebar.row>

        <x-sidebar.row :title="__('Settings')" icon="gear" :href="route('profile.settings')" :active="request()->routeIs('profile.settings*')" data-settings-open />
    </section>

    <x-sidebar.pins class="mt-4" name="pages" is-section />
</div>
