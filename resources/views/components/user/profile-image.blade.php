<div
    class="relative flex"
    @if ($onProfile)
        data-section
        data-section-refresh-on="refresh-profile-image"
        data-section-url="{{ $refreshUrl }}"
    @endif
>
    @if ($onProfile)
        <span
            class="relative w-24 h-24"
            x-data="presenceStatus({{ Js::from(['id' => $user->id, 'status' => \App\Enums\UserActivityStatus::Offline, 'labels' => $statusLabels]) }})"
            x-bind:title="label"
        >
            <x-user.avatar class="w-full h-full" :user="$user" :has-status="true" :animated="true" />

            <svg class="absolute right-1.5 bottom-1.5" width="18" height="18" viewBox="0 0 18 18">
                <rect
                    width="18"
                    height="18"
                    mask="url(#svg-mask-status-online)"
                    class="fill-current text-red-500"
                    x-bind:class="{
                        'text-green-500': status === {{ \App\Enums\UserActivityStatus::Online }},
                        'text-yellow-500': status === {{ \App\Enums\UserActivityStatus::SeenRecently }},
                        'text-red-500': status === {{ \App\Enums\UserActivityStatus::Offline }},
                    }"
                ></rect>
            </svg>
        </span>
    @else
        <x-user.avatar class="w-16 sm:w-24" :user="$user" :is-decorated="false" />
    @endif
</div>
