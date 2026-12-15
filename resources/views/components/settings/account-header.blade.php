@props(['user', 'subtitle' => null])

<div {{ $attributes->merge(['class' => 'mb-6 xl:safe-area-inset']) }}>
    <div class="flex flex-col items-center gap-1 pl-4 pr-4 text-center">
        <x-user.avatar class="w-20 mb-2" :user="$user" />

        <p class="text-lg font-semibold leading-tight">{{ $user->username }}</p>

        @if ($subtitle)
            <p class="text-sm text-secondary">{{ $subtitle }}</p>
        @endif
    </div>
</div>
