@props(['user', 'href', 'subtitle' => null])

<a
    {{ $attributes->merge(['class' => 'flex items-center gap-3 pt-2 pb-2 pl-4 pr-4 transition duration-150 ease-in-out hover:bg-tertiary']) }}
    href="{{ $href }}"
    wire:navigate
>
    <x-user.avatar class="w-12" :user="$user" />

    <div class="flex flex-col flex-1 min-w-0">
        <p class="leading-tight truncate">{{ $user->username }}</p>

        @if ($subtitle)
            <p class="text-sm leading-tight text-secondary truncate">{{ $subtitle }}</p>
        @endif
    </div>

    <span class="shrink-0 text-secondary">
        @svg('chevron_forward', 'fill-current', ['width' => 12])
    </span>
</a>
